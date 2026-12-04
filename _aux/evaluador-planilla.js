(function (root) {
  'use strict';

  var MAX_FILE = 10 * 1024 * 1024;
  var MAX_EXPANDED = 80 * 1024 * 1024;
  var MAX_ENTRY = 25 * 1024 * 1024;
  var XML_MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
  var XML_REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

  function textKey(value) {
    return String(value == null ? '' : value).normalize('NFD').replace(/[\u0300-\u036f]/g, '')
      .toUpperCase().replace(/SEPTIEMBRE/g, 'SETIEMBRE').replace(/[^A-Z0-9]/g, '');
  }

  function formulaKey(value) {
    var input = String(value || '').replace(/^\s*=/, ''), out = '', double = false, single = false;
    for (var i = 0; i < input.length; i++) {
      var ch = input[i];
      if (ch === '"' && !single) {
        out += ch;
        if (double && input[i + 1] === '"') out += input[++i];
        else double = !double;
      } else if (ch === "'" && !double) {
        out += ch;
        if (single && input[i + 1] === "'") out += input[++i];
        else single = !single;
      } else if (double) out += ch.toUpperCase();
      else if (single) out += ch.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toUpperCase();
      else if (!/\s/.test(ch) && ch !== '$') out += ch.toUpperCase();
    }
    out = out.replace(/^\+/, '').replace(/_XLFN\./g, '');
    out = out.replace(/'([^']+)'!/g, function (_, name) {
      var clean = name.replace(/\s+/g, '');
      return /^[A-Z_][A-Z0-9_.]*$/.test(clean) ? clean + '!' : "'" + clean + "'!";
    });
    return out;
  }

  function columnNumber(name) {
    var result = 0;
    for (var i = 0; i < name.length; i++) result = result * 26 + name.charCodeAt(i) - 64;
    return result;
  }

  function columnName(number) {
    var out = '';
    while (number > 0) { number--; out = String.fromCharCode(65 + number % 26) + out; number = Math.floor(number / 26); }
    return out;
  }

  function addressParts(address) {
    var match = /^\$?([A-Z]{1,3})\$?([1-9][0-9]*)$/i.exec(address || '');
    return match ? { col: columnNumber(match[1].toUpperCase()), row: Number(match[2]) } : null;
  }

  function translateShared(formula, from, to) {
    var origin = addressParts(from), dest = addressParts(to);
    if (!origin || !dest) return null;
    var dc = dest.col - origin.col, dr = dest.row - origin.row;
    var pieces = String(formula).split(/("(?:[^"]|"")*"|'(?:[^']|'')*')/g);
    return pieces.map(function (part, index) {
      if (index % 2) return part;
      return part.replace(/(^|[^A-Z0-9_.])(\$?)([A-Z]{1,3})(\$?)([1-9][0-9]*)(?![A-Z0-9_.!])/gi,
        function (whole, prefix, fixedCol, col, fixedRow, row) {
          var c = columnNumber(col.toUpperCase()) + (fixedCol ? 0 : dc);
          var r = Number(row) + (fixedRow ? 0 : dr);
          if (c < 1 || c > 16384 || r < 1 || r > 1048576) return prefix + '#REF!';
          return prefix + fixedCol + columnName(c) + fixedRow + r;
        });
    }).join('');
  }

  function outerPair(value) {
    if (value[0] !== '(' || value[value.length - 1] !== ')') return false;
    var depth = 0, quoted = false;
    for (var i = 0; i < value.length; i++) {
      if (value[i] === "'") quoted = !quoted;
      if (quoted) continue;
      if (value[i] === '(') depth++;
      if (value[i] === ')' && --depth === 0 && i !== value.length - 1) return false;
      if (depth < 0) return false;
    }
    return depth === 0 && !quoted;
  }

  function splitTop(value, operator) {
    var parts = [], depth = 0, quoted = false, start = 0;
    for (var i = 0; i < value.length; i++) {
      var ch = value[i];
      if (ch === "'") quoted = !quoted;
      if (quoted) continue;
      if (ch === '(') depth++;
      else if (ch === ')') depth--;
      else if (ch === operator && depth === 0) {
        if (i === start) return null;
        parts.push(value.slice(start, i)); start = i + 1;
      }
    }
    if (depth !== 0 || quoted || start === value.length) return null;
    if (parts.length) parts.push(value.slice(start));
    return parts;
  }

  function expandRange(value) {
    var match = /^(?:(('[^']+'|[A-Z_][A-Z0-9_.]*)!)?)([A-Z]{1,3}[1-9][0-9]*):([A-Z]{1,3}[1-9][0-9]*)$/.exec(value);
    if (!match) return null;
    var first = addressParts(match[3]), last = addressParts(match[4]), result = [];
    if (!first || !last || last.col < first.col || last.row < first.row || (last.col - first.col + 1) * (last.row - first.row + 1) > 100) return null;
    for (var row = first.row; row <= last.row; row++) {
      for (var col = first.col; col <= last.col; col++) result.push((match[1] || '') + columnName(col) + row);
    }
    return result;
  }

  function arithmeticKey(input) {
    var value = input;
    while (outerPair(value)) value = value.slice(1, -1);
    if (value[0] === '+') value = value.slice(1);
    var plus = splitTop(value, '+');
    if (plus && plus.length) {
      var sum = plus.map(arithmeticKey);
      return sum.some(function (item) { return item === null; }) ? null : 'ADD(' + sum.sort().join(',') + ')';
    }
    var divide = splitTop(value, '/');
    if (divide && divide.length === 2) {
      var left = arithmeticKey(divide[0]), right = arithmeticKey(divide[1]);
      return left === null || right === null ? null : 'DIV(' + left + ',' + right + ')';
    }
    var times = splitTop(value, '*');
    if (times && times.length) {
      var products = times.map(arithmeticKey);
      if (products.some(function (item) { return item === null; })) return null;
      products = products.filter(function (item) { return item !== 'N(1)'; });
      return products.length === 1 ? products[0] : 'MUL(' + products.sort().join(',') + ')';
    }
    if (value.indexOf('SUM(') === 0 && outerPair(value.slice(3))) {
      var inside = value.slice(4, -1), args = splitTop(inside, ',');
      if (!args) return null;
      if (!args.length) args = [inside];
      var expanded = [];
      for (var i = 0; i < args.length; i++) {
        var range = expandRange(args[i]);
        if (range) expanded.push.apply(expanded, range.map(function (x) { return 'R(' + x + ')'; }));
        else { var item = arithmeticKey(args[i]); if (item === null) return null; expanded.push(item); }
      }
      return expanded.length === 1 ? expanded[0] : 'ADD(' + expanded.sort().join(',') + ')';
    }
    if (/^(?:('[^']+'|[A-Z_][A-Z0-9_.]*)!)?[A-Z]{1,3}[1-9][0-9]*$/.test(value)) return 'R(' + value + ')';
    if (/^(?:[0-9]+(?:\.[0-9]+)?|\.[0-9]+)%?$/.test(value)) {
      var percent = value.endsWith('%');
      var n = Number(percent ? value.slice(0, -1) : value) / (percent ? 100 : 1);
      return 'N(' + String(n) + ')';
    }
    return null;
  }

  function sameFormula(actual, expected) {
    var a = formulaKey(actual), b = formulaKey(expected);
    if (a === b) return true;
    var ka = arithmeticKey(a), kb = arithmeticKey(b);
    return ka !== null && ka === kb;
  }

  function checkZip(buffer) {
    if (!(buffer instanceof ArrayBuffer) || buffer.byteLength > MAX_FILE || buffer.byteLength < 22) throw new Error('Elegí un archivo .xlsx de hasta 10 MB.');
    var view = new DataView(buffer), end = -1, limit = Math.max(0, buffer.byteLength - 65557);
    for (var i = buffer.byteLength - 22; i >= limit; i--) {
      if (view.getUint32(i, true) === 0x06054b50 && i + 22 + view.getUint16(i + 20, true) === buffer.byteLength) { end = i; break; }
    }
    if (end < 0) throw new Error('El archivo no es un libro .xlsx válido o está dañado.');
    var disk = view.getUint16(end + 4, true), cdDisk = view.getUint16(end + 6, true);
    var entries = view.getUint16(end + 10, true), size = view.getUint32(end + 12, true), offset = view.getUint32(end + 16, true);
    if (disk || cdDisk || entries > 1500 || entries === 65535 || size === 0xffffffff || offset === 0xffffffff || offset + size > end) throw new Error('El formato comprimido del archivo no se puede analizar.');
    var cursor = offset, total = 0, names = new Set(), decoder = new TextDecoder('utf-8');
    for (var n = 0; n < entries; n++) {
      if (cursor + 46 > offset + size || view.getUint32(cursor, true) !== 0x02014b50) throw new Error('El archivo contiene una estructura comprimida inválida.');
      var flags = view.getUint16(cursor + 8, true), method = view.getUint16(cursor + 10, true);
      var uncompressed = view.getUint32(cursor + 24, true), nameLength = view.getUint16(cursor + 28, true);
      var extra = view.getUint16(cursor + 30, true), comment = view.getUint16(cursor + 32, true), next = cursor + 46 + nameLength + extra + comment;
      if (next > offset + size || flags & 1 || (method !== 0 && method !== 8) || uncompressed > MAX_ENTRY) throw new Error('El archivo está protegido o contiene partes demasiado grandes.');
      var name = decoder.decode(new Uint8Array(buffer, cursor + 46, nameLength));
      var lower = name.toLowerCase();
      if (name.startsWith('/') || name.includes('\\') || name.split('/').includes('..') || names.has(lower) || lower.endsWith('vbaproject.bin')) throw new Error('El archivo contiene partes que no corresponden a un libro .xlsx seguro.');
      names.add(lower); total += uncompressed;
      if (total > MAX_EXPANDED) throw new Error('El contenido descomprimido del archivo es demasiado grande.');
      cursor = next;
    }
    if (cursor !== offset + size || !names.has('xl/workbook.xml') || !names.has('xl/_rels/workbook.xml.rels')) throw new Error('No se encontró la estructura de un libro .xlsx.');
  }

  function parseXml(text) {
    if (/<!DOCTYPE|<!ENTITY/i.test(text)) throw new Error('El archivo contiene XML no compatible.');
    var doc = new DOMParser().parseFromString(text, 'application/xml');
    if (doc.getElementsByTagName('parsererror').length) throw new Error('Una parte del archivo no se pudo leer.');
    return doc;
  }

  function all(node, name) { return Array.from(node.getElementsByTagNameNS('*', name)); }
  function children(node, name) { return Array.from(node.children || []).filter(function (child) { return child.localName === name; }); }
  function relId(node) { return node.getAttributeNS(XML_REL, 'id') || node.getAttribute('r:id') || ''; }
  function resolvePart(base, target) {
    if (!target || /^[a-z]+:/i.test(target)) return null;
    var parts = (target[0] === '/' ? target.slice(1) : base + '/' + target).split('/'), out = [];
    for (var i = 0; i < parts.length; i++) {
      if (parts[i] === '..') { if (!out.length) return null; out.pop(); }
      else if (parts[i] && parts[i] !== '.') out.push(parts[i]);
    }
    return out.join('/');
  }
  function relsPath(path) {
    var pos = path.lastIndexOf('/');
    return path.slice(0, pos) + '/_rels/' + path.slice(pos + 1) + '.rels';
  }
  async function xmlPart(zip, path, required) {
    var entry = zip.file(path);
    if (!entry) { if (required) throw new Error('Falta una parte necesaria del archivo.'); return null; }
    var text = await entry.async('string');
    if (text.length > MAX_ENTRY) throw new Error('Una parte del archivo es demasiado grande.');
    return parseXml(text);
  }
  function parseStyles(doc) {
    if (!doc) return [];
    var rootNode = doc.documentElement, fontsEl = children(rootNode, 'fonts')[0], fillsEl = children(rootNode, 'fills')[0];
    var bordersEl = children(rootNode, 'borders')[0], xfsEl = children(rootNode, 'cellXfs')[0];
    var fonts = fontsEl ? children(fontsEl, 'font').map(function (font) {
      var name = children(font, 'name')[0], scheme = children(font, 'scheme')[0];
      return name ? name.getAttribute('val') : scheme ? 'tema:' + scheme.getAttribute('val') : 'predeterminada';
    }) : [];
    var fills = fillsEl ? children(fillsEl, 'fill').map(function (fill) {
      var pattern = children(fill, 'patternFill')[0], type = pattern && pattern.getAttribute('patternType');
      return !!(type && type !== 'none' && type !== 'gray125');
    }) : [];
    var borders = bordersEl ? children(bordersEl, 'border').map(function (border) {
      return Array.from(border.children || []).some(function (side) { return ['left', 'right', 'top', 'bottom', 'start', 'end'].includes(side.localName) && !!side.getAttribute('style'); });
    }) : [];
    return xfsEl ? children(xfsEl, 'xf').map(function (xf) {
      return { font: fonts[Number(xf.getAttribute('fontId') || 0)] || '', fill: !!fills[Number(xf.getAttribute('fillId') || 0)], border: !!borders[Number(xf.getAttribute('borderId') || 0)] };
    }) : [];
  }

  async function readWorkbook(buffer, zipLibrary) {
    checkZip(buffer);
    if (!zipLibrary) throw new Error('No se cargó el lector de archivos. Revisá la conexión y volvé a intentar.');
    var zip;
    try { zip = await zipLibrary.loadAsync(buffer); }
    catch (_) { throw new Error('No se pudo abrir el archivo. Guardalo nuevamente como .xlsx y volvé a intentarlo.'); }
    var workbook = await xmlPart(zip, 'xl/workbook.xml', true);
    var relDoc = await xmlPart(zip, 'xl/_rels/workbook.xml.rels', true);
    var rels = {};
    all(relDoc, 'Relationship').forEach(function (rel) { if (rel.getAttribute('TargetMode') !== 'External') rels[rel.getAttribute('Id')] = resolvePart('xl', rel.getAttribute('Target')); });
    var sharedDoc = await xmlPart(zip, 'xl/sharedStrings.xml', false);
    var shared = sharedDoc ? all(sharedDoc, 'si').map(function (item) { return all(item, 't').map(function (t) { return t.textContent; }).join(''); }) : [];
    var styles = parseStyles(await xmlPart(zip, 'xl/styles.xml', false));
    var calc = all(workbook, 'calcPr')[0], result = { sheets: {}, styles: styles, calcMode: calc ? calc.getAttribute('calcMode') || 'auto' : 'auto' };
    var sheetNodes = all(workbook, 'sheet');
    if (sheetNodes.length > 100) throw new Error('El libro tiene demasiadas hojas para esta revisión.');
    for (var i = 0; i < sheetNodes.length; i++) {
      var sheetNode = sheetNodes[i], name = sheetNode.getAttribute('name'), path = rels[relId(sheetNode)];
      if (!name || !path || !path.startsWith('xl/worksheets/')) continue;
      var sheetDoc = await xmlPart(zip, path, true), cells = {}, masters = {}, rowStyles = {}, colStyles = [];
      var sheet = { name: name, cells: cells, links: [], hasDrawing: all(sheetDoc, 'drawing').length > 0 };
      all(sheetDoc, 'col').forEach(function (col) { if (col.hasAttribute('style')) colStyles.push({ min: Number(col.getAttribute('min')), max: Number(col.getAttribute('max')), style: Number(col.getAttribute('style')) }); });
      all(sheetDoc, 'row').forEach(function (row) { if (row.hasAttribute('s')) rowStyles[Number(row.getAttribute('r'))] = Number(row.getAttribute('s')); });
      var nodes = all(sheetDoc, 'c');
      if (nodes.length > 150000) throw new Error('Una hoja contiene demasiadas celdas para esta revisión.');
      nodes.forEach(function (c) {
        var ref = (c.getAttribute('r') || '').toUpperCase(), parts = addressParts(ref);
        if (!parts) return;
        var f = children(c, 'f')[0], v = children(c, 'v')[0], type = c.getAttribute('t') || '';
        var value = v ? v.textContent : '';
        if (type === 's') value = shared[Number(value)] || '';
        else if (type === 'inlineStr') { var item = children(c, 'is')[0]; value = item ? all(item, 't').map(function (x) { return x.textContent; }).join('') : ''; }
        else if ((type === '' || type === 'n') && value !== '' && Number.isFinite(Number(value))) value = Number(value);
        var style = c.hasAttribute('s') ? Number(c.getAttribute('s')) : rowStyles[parts.row];
        if (style === undefined) { var col = colStyles.find(function (x) { return x.min <= parts.col && parts.col <= x.max; }); style = col ? col.style : 0; }
        var cell = { value: value, type: type, style: style, formula: f ? f.textContent : null, shared: f && f.getAttribute('t') === 'shared' ? f.getAttribute('si') : null };
        cells[ref] = cell;
        if (cell.shared !== null && cell.formula) masters[cell.shared] = { address: ref, formula: cell.formula };
      });
      Object.keys(cells).forEach(function (ref) {
        var cell = cells[ref];
        if (cell.shared !== null && !cell.formula) {
          var master = masters[cell.shared];
          cell.formula = master ? translateShared(master.formula, master.address, ref) : null;
          if (!master) cell.unreadableFormula = true;
        }
      });
      all(sheetDoc, 'hyperlink').forEach(function (link) { var location = link.getAttribute('location'); if (location) sheet.links.push(location); });
      var sheetRels = await xmlPart(zip, relsPath(path), false);
      if (sheetRels) all(sheetRels, 'Relationship').forEach(function (rel) {
        var type = rel.getAttribute('Type') || '', target = rel.getAttribute('Target') || '';
        if (type.endsWith('/hyperlink')) sheet.links.push(target);
      });
      Object.keys(cells).forEach(function (ref) { var f = cells[ref].formula; if (f && /HYPERLINK\s*\(/i.test(f)) sheet.links.push(f); });
      var sheetKey = textKey(name);
      if (result.sheets[sheetKey]) throw new Error('Hay hojas con nombres demasiado parecidos para distinguirlas. Revisá sus nombres y volvé a intentar.');
      result.sheets[sheetKey] = sheet;
    }
    return result;
  }

  function describeList(items, limit) {
    var shown = items.slice(0, limit || 6), suffix = items.length > shown.length ? ' y ' + (items.length - shown.length) + ' más' : '';
    return shown.join(', ') + suffix;
  }
  function labelMatches(actual, expected) {
    var key = textKey(actual);
    if (!key) return false;
    return expected.contains ? expected.contains.every(function (part) { return key.includes(textKey(part)); }) : key === textKey(expected.text);
  }
  function mark(lower, upper, notes) {
    var status = lower === upper ? (lower === 1 ? 'cumple' : lower === 0.5 ? 'parcial' : 'no-cumple') : 'revisar';
    return { status: status, min: lower, max: upper, notes: notes };
  }

  function scoreSheet(book, reference) {
    var sheet = book.sheets[textKey(reference.name)];
    if (!sheet) return { result: mark(0, 0, ['No se encontró la hoja «' + reference.name + '».']), found: false, formulas: { total: Object.keys(reference.formulas).length, same: 0, missing: Object.keys(reference.formulas).length, different: 0, errors: 0 } };
    var cells = sheet.cells, missingLabels = [], differentLabels = [], wrongNumbers = [], missingFormulas = [], relocatedFormulas = [], differentFormulas = [], formulaErrors = [], matched = 0;
    var extraFormula = Object.keys(cells).some(function (address) {
      var cell = cells[address], optional = reference.optionalFormulas && reference.optionalFormulas[address];
      return cell.formula && !reference.formulas[address] && !(optional && sameFormula(cell.formula, optional)) && !/^\s*=?\s*HYPERLINK\s*\(/i.test(cell.formula);
    });
    var allText = Object.keys(cells).filter(function (a) { return typeof cells[a].value === 'string' && cells[a].value.trim(); });
    reference.labels.forEach(function (label) {
      var cell = cells[label.cell], value = cell ? cell.value : '';
      if (labelMatches(value, label)) { matched++; return; }
      var elsewhere = allText.find(function (address) { return address !== label.cell && labelMatches(cells[address].value, label); });
      var description = label.cell + ' («' + (label.text || label.contains.join(' ')) + '»)' + (elsewhere ? ', ubicado en ' + elsewhere : '');
      if (value !== '' && value !== null && value !== undefined || elsewhere || sheet.hasDrawing) differentLabels.push(description);
      else missingLabels.push(description);
    });
    Object.keys(reference.numbers || {}).forEach(function (address) {
      var cell = cells[address], expected = reference.numbers[address];
      if (cell && typeof cell.value === 'number' && Math.abs(cell.value - expected) < 0.000001) matched++;
      else wrongNumbers.push(address + ' (debe ser ' + (expected * (expected < 1 ? 100 : 1)) + (expected < 1 ? '%' : '') + ')');
    });
    var formulaRefs = Object.keys(reference.formulas), same = 0;
    formulaRefs.forEach(function (address) {
      var cell = cells[address];
      if (!cell || (!cell.formula && !cell.unreadableFormula)) {
        if (extraFormula || differentLabels.some(function (label) { return label.includes(', ubicado en '); })) relocatedFormulas.push(address);
        else missingFormulas.push(address);
        return;
      }
      if (cell.type === 'e' || (cell.formula && /#REF!|#DIV\/0!|#VALUE!|#NAME\?|#N\/A|#NUM!|#NULL!/i.test(cell.formula))) { formulaErrors.push(address); return; }
      if (cell.unreadableFormula || !sameFormula(cell.formula, reference.formulas[address])) differentFormulas.push(address);
      else { same++; matched++; }
    });
    var missingLinks = [];
    (reference.links || []).forEach(function (target) {
      if (!sheet.links.some(function (link) { return textKey(link).includes(textKey(target)); })) missingLinks.push(target);
    });
    var total = reference.labels.length + Object.keys(reference.numbers || {}).length + formulaRefs.length;
    var known = missingLabels.length + wrongNumbers.length + missingFormulas.length + formulaErrors.length;
    var uncertain = differentLabels.length + relocatedFormulas.length + differentFormulas.length + missingLinks.length;
    var notes = [];
    if (missingLabels.length) notes.push('Faltan rótulos en ' + describeList(missingLabels) + '.');
    if (differentLabels.length) notes.push('Revisá los rótulos de ' + describeList(differentLabels) + '; pueden estar en otra celda o escritos de otra manera.');
    if (wrongNumbers.length) notes.push('Comprobá estos datos fijos: ' + describeList(wrongNumbers) + '.');
    if (missingFormulas.length) notes.push('Faltan fórmulas en ' + describeList(missingFormulas) + '.');
    if (relocatedFormulas.length) notes.push('No se encontró una fórmula en ' + describeList(relocatedFormulas) + '; como la hoja parece reorganizada, comprobá si está en otra celda.');
    if (formulaErrors.length) notes.push('Hay errores visibles en ' + describeList(formulaErrors) + '.');
    if (differentFormulas.length) notes.push('Revisá las fórmulas de ' + describeList(differentFormulas) + ': son diferentes a las de la muestra y podrían ser una alternativa válida.');
    if (missingLinks.length) notes.push('No se pudieron confirmar los enlaces a ' + describeList(missingLinks) + '; probalos en Excel.');
    if (!notes.length) notes.push('Se encontraron los rótulos y cálculos que se comprueban en esta hoja.');
    var lower, upper;
    if (!known && !uncertain) lower = upper = 1;
    else if (known) { upper = 0.5; lower = matched >= total / 2 ? 0.5 : 0; if (!uncertain) upper = lower; }
    else { lower = matched >= total / 2 ? 0.5 : 0; upper = 1; }
    return { result: mark(lower, upper, notes), found: true, formulas: { total: formulaRefs.length, same: same, missing: missingFormulas.length, different: differentFormulas.length + relocatedFormulas.length, errors: formulaErrors.length } };
  }

  function scorePresentation(book, refs) {
    if (!book.styles.length) return mark(0, 1, ['No se pudo leer el formato: revisá manualmente la presentación de las hojas.']);
    var lacking = [], families = {}, present = 0, styledSheets = 0;
    refs.forEach(function (ref) {
      var sheet = book.sheets[textKey(ref.name)];
      if (!sheet) { lacking.push(ref.name + ' (no encontrada)'); return; }
      present++;
      var fill = false, border = false, fonts = new Set();
      Object.keys(sheet.cells).forEach(function (address) {
        var cell = sheet.cells[address], style = book.styles[cell.style] || {};
        fill = fill || !!style.fill; border = border || !!style.border;
        if (cell.value !== '' && typeof cell.value === 'string' && style.font) fonts.add(textKey(style.font));
      });
      fonts.forEach(function (font) { families[font] = (families[font] || 0) + 1; });
      if (fill && border) styledSheets++;
      else lacking.push(ref.name + (!fill && !border ? ' (relleno y bordes)' : !fill ? ' (relleno)' : ' (bordes)'));
    });
    var commonFont = Object.keys(families).some(function (font) { return families[font] === present && present > 0; });
    if (!lacking.length && commonFont) return mark(1, 1, ['Se detectaron rellenos y bordes en las hojas, y una tipografía común. No se compararon tonos, tamaños ni ubicación de íconos.']);
    var notes = [];
    if (lacking.length) notes.push('Revisá la presentación de ' + describeList(lacking) + '.');
    if (!commonFont) notes.push('No se pudo confirmar una tipografía común en todas las hojas; verificá que el conjunto sea coherente.');
    if (styledSheets === 0) return mark(0, 0.5, notes);
    if (lacking.length || !commonFont) return mark(0.5, 1, notes);
    return mark(0.5, 1, notes);
  }

  function evaluate(book, reference) {
    var items = [], formulaTotal = 0, formulaSame = 0, formulaMissing = 0, formulaDifferent = 0, formulaErrors = 0;
    reference.sheets.forEach(function (ref, index) {
      var review = scoreSheet(book, ref);
      items.push({ number: index + 1, title: ref.name, status: review.result.status, min: review.result.min, max: review.result.max, notes: review.result.notes });
      formulaTotal += review.formulas.total; formulaSame += review.formulas.same; formulaMissing += review.formulas.missing;
      formulaDifferent += review.formulas.different; formulaErrors += review.formulas.errors;
    });
    var extraErrors = [], extraFormulas = [];
    Object.keys(book.sheets).forEach(function (name) {
      var sheet = book.sheets[name];
      var ref = reference.sheets.find(function (expected) { return textKey(expected.name) === name; });
      Object.keys(sheet.cells).forEach(function (address) {
        var cell = sheet.cells[address];
        if (cell.type === 'e' || cell.formula && /#REF!|#DIV\/0!|#VALUE!|#NAME\?|#N\/A|#NUM!|#NULL!/i.test(cell.formula)) extraErrors.push(sheet.name + ' ' + address);
        var optional = ref && ref.optionalFormulas && ref.optionalFormulas[address];
        if (ref && cell.formula && !ref.formulas[address] && !(optional && sameFormula(cell.formula, optional)) && !/^\s*=?\s*HYPERLINK\s*\(/i.test(cell.formula)) extraFormulas.push(sheet.name + ' ' + address);
      });
    });
    var globalNotes = [], globalResult;
    if (formulaMissing) globalNotes.push(formulaMissing === 1 ? 'Falta 1 fórmula en las hojas indicadas arriba.' : 'Faltan ' + formulaMissing + ' fórmulas en las hojas indicadas arriba.');
    if (formulaDifferent) globalNotes.push(formulaDifferent === 1 ? '1 fórmula es distinta: revisá sus referencias y resultados antes de descontar puntos.' : formulaDifferent + ' fórmulas son distintas: revisá sus referencias y resultados antes de descontar puntos.');
    if (extraFormulas.length) globalNotes.push('Hay fórmulas adicionales en ' + describeList(extraFormulas) + '; comprobá que sean necesarias y no generen referencias circulares.');
    if (extraErrors.length) globalNotes.push('Se detectaron errores en ' + describeList(extraErrors) + '.');
    if (book.calcMode === 'manual') globalNotes.push('El cálculo del libro está en modo manual; actualizá y probá los resultados en Excel.');
    if (!globalNotes.length) globalNotes.push('Las fórmulas y referencias comprobadas coinciden con la muestra. Probá cambiando datos en Excel para confirmar que los resultados se actualicen.');
    var definite = formulaMissing + formulaErrors + extraErrors.length;
    var unknown = formulaDifferent + extraFormulas.length + (book.calcMode === 'manual' ? 1 : 0);
    if (!definite && !unknown) globalResult = mark(1, 1, globalNotes);
    else if (definite) {
      var minimum = formulaTotal && formulaSame >= formulaTotal / 2 ? 0.5 : 0;
      globalResult = mark(minimum, unknown ? 0.5 : minimum, globalNotes);
    } else globalResult = mark(0.5, 1, globalNotes);
    items.push({ number: 14, title: 'Fórmulas y vínculos entre hojas', status: globalResult.status, min: globalResult.min, max: globalResult.max, notes: globalResult.notes });
    var presentation = scorePresentation(book, reference.sheets);
    items.push({ number: 15, title: 'Presentación general', status: presentation.status, min: presentation.min, max: presentation.max, notes: presentation.notes });
    return { items: items, min: items.reduce(function (n, item) { return n + item.min; }, 0), max: items.reduce(function (n, item) { return n + item.max; }, 0), checkedFormulas: formulaTotal, matchedFormulas: formulaSame };
  }

  root.STEAMPlanilla = { textKey: textKey, formulaKey: formulaKey, sameFormula: sameFormula, translateShared: translateShared, checkZip: checkZip, readWorkbook: readWorkbook, evaluate: evaluate };
})(typeof globalThis !== 'undefined' ? globalThis : window);
