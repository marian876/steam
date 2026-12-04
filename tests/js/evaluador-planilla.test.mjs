import test from 'node:test';
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import '../../_aux/evaluador-planilla.js';

const api = globalThis.STEAMPlanilla;
const reference = JSON.parse(await readFile(new URL('../../_aux/contabilidad-referencia.json', import.meta.url), 'utf8'));

function completeWorkbook() {
  const book = { sheets: {}, styles: [{ font: 'Trebuchet MS', fill: true, border: true }], calcMode: 'auto' };
  for (const sheet of reference.sheets) {
    const cells = {};
    for (const label of sheet.labels) cells[label.cell] = { value: label.text ?? 'PROYECTO STEM', style: 0, type: 's', formula: null };
    for (const [cell, value] of Object.entries(sheet.numbers || {})) cells[cell] = { value, style: 0, type: 'n', formula: null };
    for (const [cell, formula] of Object.entries(sheet.formulas)) cells[cell] = { value: 0, style: 0, type: 'n', formula };
    book.sheets[api.textKey(sheet.name)] = { name: sheet.name, cells, links: (sheet.links || []).map(name => `'${name}'!A1`), hasDrawing: false };
  }
  return book;
}

test('una estructura completa alcanza 15 puntos aunque use otra tipografía', () => {
  const result = api.evaluate(completeWorkbook(), reference);
  assert.equal(result.items.length, 15);
  assert.equal(result.min, 15);
  assert.equal(result.max, 15);
  assert.equal(result.matchedFormulas, 1342);
});

test('ignora mayúsculas, tildes y espacios adicionales en los rótulos', () => {
  const book = completeWorkbook();
  book.sheets[api.textKey('Plan de Inversión')].cells.B6.value = '  muebles   y   utiles  ';
  assert.equal(api.evaluate(book, reference).items[2].status, 'cumple');
});

test('una fórmula ausente reduce el criterio de su hoja y el de vínculos', () => {
  const book = completeWorkbook();
  book.sheets[api.textKey('Cuadro de Ventas')].cells.C8.formula = null;
  const result = api.evaluate(book, reference);
  assert.equal(result.items[8].status, 'parcial');
  assert.equal(result.items[8].min, 0.5);
  assert.equal(result.items[13].min, 0.5);
  assert.match(result.items[8].notes.join(' '), /C8/);
});

test('una fórmula distinta se señala para revisión sin asumir que es incorrecta', () => {
  const book = completeWorkbook();
  book.sheets[api.textKey('Cuadro de Ventas')].cells.C8.formula = '=C6+C7';
  const result = api.evaluate(book, reference);
  assert.equal(result.items[8].status, 'revisar');
  assert.equal(result.items[8].min, 0.5);
  assert.equal(result.items[8].max, 1);
  assert.match(result.items[8].notes.join(' '), /C8/);
});

test('una fórmula que puede estar en otra posición queda pendiente de revisión', () => {
  const book = completeWorkbook();
  const sheet = book.sheets[api.textKey('Cuadro de Ventas')];
  sheet.cells.C8.formula = null;
  sheet.cells.C40 = { value: 0, style: 0, type: 'n', formula: '=C6*C7' };
  const result = api.evaluate(book, reference);
  assert.equal(result.items[8].status, 'revisar');
  assert.equal(result.items[8].min, 0.5);
  assert.equal(result.items[8].max, 1);
  assert.match(result.items[8].notes.join(' '), /otra celda/);
});

test('acepta una fórmula opcional de precio de referencia sin descontar puntos', () => {
  const book = completeWorkbook();
  book.sheets[api.textKey('Cuadro de Compras')].cells.C78 = { value: 0, style: 0, type: 'n', formula: '=C76' };
  const result = api.evaluate(book, reference);
  assert.equal(result.min, 15);
  assert.equal(result.max, 15);
});

test('una fórmula extra que no se puede evaluar queda pendiente de revisión', () => {
  const book = completeWorkbook();
  book.sheets[api.textKey('Cuadro de Compras')].cells.C78 = { value: 0, style: 0, type: 'n', formula: '=DESREF(C76;0;0)' };
  const result = api.evaluate(book, reference);
  assert.equal(result.items[13].status, 'revisar');
  assert.match(result.items[13].notes.join(' '), /C78/);
});

test('una hoja faltante recibe cero y se identifica por su nombre', () => {
  const book = completeWorkbook();
  delete book.sheets[api.textKey('RRHH')];
  const item = api.evaluate(book, reference).items[4];
  assert.equal(item.min, 0);
  assert.equal(item.max, 0);
  assert.match(item.notes[0], /RRHH/);
});

test('reconoce algunas fórmulas equivalentes y distingue operaciones diferentes', () => {
  assert.equal(api.sameFormula('=SUM(C5:C6)', '=C6+C5'), true);
  assert.equal(api.sameFormula('=C6*60%', '=0.6*C6'), true);
  assert.equal(api.sameFormula('=C6+C7', '=C6*C7'), false);
  assert.equal(api.sameFormula('=C8', '=C8*1'), true);
});

test('ajusta fórmulas compartidas sin mover referencias absolutas ni textos', () => {
  assert.equal(api.translateShared('IF(A8="A8",1,A8)*D8*$E$6', 'E8', 'E10'), 'IF(A10="A8",1,A10)*D10*$E$6');
  assert.equal(api.translateShared("'Cuadro de Ventas'!C27", 'C6', 'D6'), "'Cuadro de Ventas'!D27");
});

test('rechaza un archivo que no sea un libro zip', () => {
  assert.throws(() => api.checkZip(new ArrayBuffer(30)), /válido|dañado/i);
});
