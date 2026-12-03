<?php

namespace App\Support;

use App\Models\Grupo;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Marketing · STEAM Project 3° BATAN.
 * Etapas, consignas (en inglés para los alumnos), plantillas por etapa y
 * opciones del formulario P2P en papel «Design – Evolution Book».
 */
class MarketingSteam
{
    public const MATERIA = 'Marketing';

    public const MODULO = 'marketing';

    /** Secciones de 3° BATAN que trabajan el proyecto. */
    public const SECCIONES = ['A', 'B'];

    public const TIPO_ARCHIVO = 'archivo';

    public const TIPO_FISICA = 'fisica';

    public const TIPO_ENCUESTA = 'encuesta';

    /** Opciones del formulario P2P (se guardan tal cual figuran en el papel). */
    public const P2P_ETAPAS = ['Brand Name', 'Logo', 'Packaging Sketch/Digital Mockup', 'Real Prototype', 'Label', 'Finished Packaging', 'Nothing yet'];

    public const P2P_FALTANTES = ['Product visibility', 'Logo size', 'Colors', 'Product information', 'Shelf impact', 'Readability', 'Brand personality', 'Packaging material', 'Practicality', 'Other'];

    public const P2P_GONDOLA = ['Definitely', 'Maybe', 'Probably not'];

    /**
     * Etapas del año. La fecha es mes-día (se completa con el año elegido).
     * a_confirmar: fechas que el documento marca como propuestas.
     */
    public static function etapas(): array
    {
        return [
            'mkt-0' => [
                'titulo' => 'Marketing · Stage 0 · Kick-off and brainstorming',
                'tipo' => self::TIPO_ARCHIVO, 'fecha' => '03-19', 'a_confirmar' => false,
                'consigna' => "Choose a product idea for the theme \"Materials Science, Design, Consumption and Quality of Life\". Use the brainstorming chart to decide what it is made of, how it looks, why people would buy it and how it improves their daily lives.\n\n"
                    ."Steps\n"
                    ."1. Read the SIL STEAM document: rationale, SDGs and general objective.\n"
                    ."2. Create the Group Folder in Teams and save every piece of evidence there.\n"
                    ."3. Fill in the brainstorming chart: Materials Science, Design, Consumption and Quality of Life.\n"
                    ."4. Choose one product and write one paragraph explaining the choice.\n\n"
                    ."Deliverable: the completed brainstorming chart and the paragraph with your chosen idea.\n"
                    .'Remember: your product must respond to an SDG and improve daily life. Being tasty or pretty is not enough.',
            ],
            'mkt-1' => [
                'titulo' => 'Marketing · Stage 1 · Segmentation',
                'tipo' => self::TIPO_ARCHIVO, 'fecha' => '03-31', 'a_confirmar' => false,
                'consigna' => "Describe your brand's customer segment: the general market and the specific target market.\n\n"
                    ."Steps\n"
                    ."1. Define the general market.\n"
                    ."2. Define the specific target market using the five criteria: Geography, Demographics, Psychographics, Benefits sought and Usage rate.\n"
                    ."3. Explain why this segment needs your product.\n\n"
                    ."Deliverable: the text with both markets and the five criteria.\n"
                    .'Remember: "for everyone" is not a target. Your target needs an age range, a socioeconomic level and a lifestyle.',
            ],
            'mkt-2' => [
                'titulo' => 'Marketing · Stage 2 · Product',
                'tipo' => self::TIPO_ARCHIVO, 'fecha' => '04-23', 'a_confirmar' => false,
                'consigna' => "Describe your product features, explain what makes it different from others in the market and fill in the cost chart.\n\n"
                    ."Steps\n"
                    ."1. List the product features.\n"
                    ."2. Answer: what makes your product different from others in the market?\n"
                    ."3. Fill in the cost chart in guaraníes: product materials, packaging, labeling and promotion materials.\n\n"
                    ."Deliverable: features, competitive advantage and cost chart.\n"
                    .'Remember: use real prices. The cost chart will also be used for the price and in Accounting. Do not leave the packaging and the label out of the cost.',
            ],
            'mkt-3' => [
                'titulo' => 'Marketing · Stage 3 · Branding Identity Book',
                'tipo' => self::TIPO_ARCHIVO, 'fecha' => '05-28', 'a_confirmar' => false,
                'consigna' => "Create your Branding Identity Book: brand name and mark, colours in three formats, typography and at least three mockups.\n\n"
                    ."Steps\n"
                    ."1. Brand name and mark. Discuss the brand's \"look and feel\". Define the final name and whether the logo has a brand mark.\n"
                    ."2. Colours. Use one to three colours: one main colour and one alternative colour for descriptive texts. Give each one in CMYK, RGB and HEX.\n"
                    ."3. Typography. Choose about two fonts from Google Fonts or dafont: one for the brand name and one for texts. Explain the name, style and weight of each.\n"
                    ."4. Mockups. Create at least three mockups of your own: merchandising and a realistic packaging with information labelling.\n\n"
                    ."Deliverable: the Branding Identity Book as a PDF, shown in class at the end of May.\n"
                    .'Remember: "realistic" means your group can really make it for the defense. From April on, start your macro document in Word and make sure every member has the updated files.',
            ],
            'mkt-4-1' => [
                'titulo' => 'Marketing · Stage 4 · Packaging Evolution Book · 1st physical delivery',
                'tipo' => self::TIPO_FISICA, 'fecha' => '07-02', 'a_confirmar' => true,
                'consigna' => "Bring your physical packaging with the real product inside. This is a first physical prototype of the packaging and the label.\n\n"
                    ."Checklist (bring each item, not only the digital image)\n"
                    ."- The container or package.\n"
                    ."- The label, with product information: ingredients or materials, how to store it and warnings.\n"
                    ."- The real product inside.\n\n"
                    ."Upload to the platform\n"
                    ."- Photos of the packaging: front, back and label (at least 3 photos). You may add the May digital mockup to compare.\n"
                    ."- Which material you used and why it changed from the mockup, one line per change.\n\n"
                    .'Remember: bringing the physical product is the delivery. The digital image alone does not count as progress.',
            ],
            'mkt-4-2' => [
                'titulo' => 'Marketing · Stage 4 · Packaging Evolution Book · 2nd physical delivery',
                'tipo' => self::TIPO_FISICA, 'fecha' => '09-16', 'a_confirmar' => true,
                'consigna' => "Bring an improved version of your physical packaging, with the real product inside. It must show the improvements suggested by your teacher and by your peers in the P2P evaluation.\n\n"
                    ."Checklist\n"
                    ."- The container or package.\n"
                    ."- The complete information label.\n"
                    ."- The real product inside.\n\n"
                    ."Upload to the platform\n"
                    ."- Photos of the packaging: front, back and label (at least 3 photos).\n"
                    ."- The improvements you applied, one line per improvement (for example: \"Bigger logo, as our peers suggested\").\n\n"
                    .'Remember: do not change to a generic container, like a zip bag, without explaining why.',
            ],
            'mkt-4-3' => [
                'titulo' => 'Marketing · Stage 4 · Packaging Evolution Book · Final delivery (defense)',
                'tipo' => self::TIPO_FISICA, 'fecha' => '11-12', 'a_confirmar' => true,
                'consigna' => "Present your finished packaging with the real product at the defense.\n\n"
                    ."Checklist\n"
                    ."- The finished packaging.\n"
                    ."- The complete information label.\n"
                    ."- The real product inside.\n\n"
                    ."Upload to the platform\n"
                    ."- Photos of the final packaging: front, back and label (at least 3 photos).\n"
                    ."- The improvements you applied since the 2nd delivery, one line per improvement.\n\n"
                    .'At the defense, your group presents the five Marketing indicators, the macro document and the final packaging with the product.',
            ],
            'mkt-5' => [
                'titulo' => 'Marketing · Stage 5 · Market Research (with Maths)',
                'tipo' => self::TIPO_ENCUESTA, 'fecha' => '08-27', 'a_confirmar' => true,
                'consigna' => "Plan and carry out a market research study about your product, together with Maths.\n\n"
                    ."Steps\n"
                    ."1. Research problem. What do you want to learn? State your hypothesis and objectives: level of interest, price range and brand perception.\n"
                    ."2. Target audience. Use the buyer persona. Respondents must match the target's age, gender and socioeconomic level, with a balance of about 50/50.\n"
                    ."3. Survey design. Write 8 to 10 questions: closed and multiple choice, with only one or two open questions.\n"
                    ."4. Approval. Upload the questionnaire here and wait for approval before sending it.\n"
                    ."5. Implementation. Collect at least 60 answers with Google Forms or in person.\n"
                    ."6. Data analysis. Tabulate the answers and show percentages in bar or pie charts.\n"
                    ."7. Interpretation and conclusions. Explain what the data shows, whether the idea is confirmed or needs changes, and which decisions you will make.\n\n"
                    ."Deliverables: first the questionnaire (step 1 on the platform); after approval, the report with tables, charts and conclusions (step 2).\n"
                    .'No survey can be distributed without the approval of the Maths or the Marketing teacher. Do not survey only your classmates if your target is different.',
            ],
            'mkt-6' => [
                'titulo' => 'Marketing · Stage 6 · Media Plan',
                'tipo' => self::TIPO_ARCHIVO, 'fecha' => '10-15', 'a_confirmar' => true,
                'consigna' => "Explain the advertising and PR tactics you will use, with the type of media, objective, content, frequency and estimated cost of each one.\n\n"
                    ."Steps\n"
                    ."1. Choose the channels: social media, paid ads, influencers, school events and others.\n"
                    ."2. For each one, complete the media plan chart: media, type, objective, content or action, frequency and estimated cost.\n"
                    ."3. Add up the total cost and check that it fits the budget from the Product stage.\n\n"
                    ."Deliverable: the media plan chart with the total cost.\n"
                    .'Remember: every action needs an objective. A free action is also data (Gs. 0). Do not list social networks without frequency or content.',
            ],
        ];
    }

    /** Plantillas incluidas en el repositorio, por etapa (ruta en el disco local). */
    public static function plantillas(): array
    {
        $base = 'materiales-modulos/marketing/';

        return [
            ['etapa' => 'mkt-0', 'titulo' => 'Consignas originales de Marketing (PDF)', 'archivo' => $base.'STEAM_Guidelines_Marketing_3rd_BATAN.pdf'],
            ['etapa' => 'mkt-0', 'titulo' => 'Cuadro para la lluvia de ideas (Word)', 'archivo' => $base.'Stage0_Brainstorming_Chart.docx'],
            ['etapa' => 'mkt-1', 'titulo' => 'Plantilla de segmentación (Word)', 'archivo' => $base.'Stage1_Segmentation_Template.docx'],
            ['etapa' => 'mkt-2', 'titulo' => 'Planilla de costos en guaraníes (Excel)', 'archivo' => $base.'Stage2_Cost_Chart_Gs.xlsx'],
            ['etapa' => 'mkt-3', 'titulo' => 'Plantilla del Brand Identity Book (Word)', 'archivo' => $base.'Stage3_Branding_Identity_Book_Template.docx'],
            ['etapa' => 'mkt-3', 'titulo' => 'Guía de colores y tipografías (Word)', 'archivo' => $base.'Stage3_Colour_and_Typography_Guide.docx'],
            ['etapa' => 'mkt-5', 'titulo' => 'Guía para preparar la encuesta (Word)', 'archivo' => $base.'Stage5_Survey_Guide.docx'],
            ['etapa' => 'mkt-6', 'titulo' => 'Planilla del plan de medios (Excel)', 'archivo' => $base.'Stage6_Media_Plan_Chart.xlsx'],
        ];
    }

    public static function hayEsquema(): bool
    {
        return Schema::hasColumn('aula_tareas', 'etapa') && Schema::hasTable('p2p_evaluaciones');
    }

    /** Curso de la plataforma («3ro BATAN A») para una sección. */
    public static function curso(string $seccion): string
    {
        return '3ro BATAN '.strtoupper($seccion);
    }

    /** Grupos activos de 3° BATAN A y B de un año. */
    public static function grupos(int $anio): Collection
    {
        return Grupo::where('anio', $anio)->where('activo', true)
            ->where('curso', 'like', '3%')
            ->whereRaw('UPPER(TRIM(especialidad)) = ?', ['BATAN'])
            ->whereIn(DB::raw('UPPER(TRIM(seccion))'), self::SECCIONES)
            ->ordenados()->get();
    }

    public static function fecha(string $clave, int $anio): Carbon
    {
        return Carbon::parse($anio.'-'.self::etapas()[$clave]['fecha'].' 23:59:00', 'America/Asuncion');
    }

    /**
     * Crea (sin duplicar) una tarea por etapa para cada grupo de 3° BATAN A y B,
     * los plazos por curso del calendario y los archivos de cada etapa.
     * Devuelve la cantidad de tareas nuevas.
     */
    public static function crearEtapas(int $anio, int $docenteId): int
    {
        $grupos = self::grupos($anio);
        $nuevas = 0;
        DB::transaction(function () use ($grupos, $anio, $docenteId, &$nuevas) {
            foreach (self::etapas() as $clave => $etapa) {
                foreach ($grupos as $grupo) {
                    $existe = DB::table('aula_tareas')->where('grupo_id', $grupo->id)->where('etapa', $clave)->exists();
                    if ($existe) {
                        continue;
                    }
                    DB::table('aula_tareas')->insert([
                        'grupo_id' => $grupo->id, 'docente_id' => $docenteId,
                        'titulo' => $etapa['titulo'], 'materia' => self::MATERIA, 'consigna' => $etapa['consigna'],
                        'vence_en' => self::fecha($clave, $anio)->format('Y-m-d H:i:s'),
                        'etapa' => $clave, 'tipo' => $etapa['tipo'], 'fecha_a_confirmar' => $etapa['a_confirmar'],
                        'permite_nueva_entrega' => false, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $nuevas++;
                }
                if (Schema::hasTable('aula_plazos')) {
                    foreach ($grupos->map(fn ($g) => ConfiguracionAula::cursoGrupo($g))->filter()->unique() as $curso) {
                        $vence = self::fecha($clave, $anio);
                        $hay = DB::table('aula_plazos')->where('curso', $curso)->where('materia', self::MATERIA)
                            ->where('etapa', $etapa['titulo'])->whereYear('vence_en', $anio)->exists();
                        if (! $hay) {
                            DB::table('aula_plazos')->insert([
                                'docente_id' => $docenteId, 'curso' => $curso, 'materia' => self::MATERIA,
                                'etapa' => $etapa['titulo'], 'descripcion' => $etapa['a_confirmar'] ? 'Fecha a confirmar' : null,
                                'vence_en' => $vence->format('Y-m-d H:i:s'), 'created_at' => now(), 'updated_at' => now(),
                            ]);
                        }
                    }
                }
            }
            self::registrarPlantillas($docenteId);
        });

        return $nuevas;
    }

    /** Registra en archivos_modulos las plantillas incluidas que todavía no figuran. */
    public static function registrarPlantillas(int $userId): void
    {
        if (! Schema::hasColumn('archivos_modulos', 'etapa')) {
            return;
        }
        foreach (self::plantillas() as $p) {
            if (DB::table('archivos_modulos')->where('modulo', self::MODULO)->where('archivo', $p['archivo'])->exists()) {
                continue;
            }
            DB::table('archivos_modulos')->insert([
                'modulo' => self::MODULO, 'etapa' => $p['etapa'], 'titulo' => $p['titulo'],
                'archivo' => $p['archivo'], 'nombre_original' => basename($p['archivo']),
                'activo' => true, 'user_id' => $userId, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    /**
     * Cambia la fecha de una etapa para todos los grupos de un curso
     * (tareas y plazo del calendario).
     */
    public static function cambiarFecha(string $clave, string $curso, int $anio, Carbon $vence, bool $aConfirmar): int
    {
        $etapa = self::etapas()[$clave];
        $ids = self::grupos($anio)->filter(fn ($g) => ConfiguracionAula::cursoGrupo($g) === $curso)->pluck('id');

        return DB::transaction(function () use ($ids, $clave, $vence, $aConfirmar, $etapa, $curso, $anio) {
            $n = DB::table('aula_tareas')->whereIn('grupo_id', $ids)->where('etapa', $clave)
                ->update(['vence_en' => $vence->format('Y-m-d H:i:s'), 'fecha_a_confirmar' => $aConfirmar, 'updated_at' => now()]);
            if (Schema::hasTable('aula_plazos')) {
                DB::table('aula_plazos')->where('curso', $curso)->where('materia', self::MATERIA)
                    ->where('etapa', $etapa['titulo'])->whereYear('vence_en', $anio)
                    ->update(['vence_en' => $vence->format('Y-m-d H:i:s'), 'descripcion' => $aConfirmar ? 'Fecha a confirmar' : null, 'updated_at' => now()]);
            }

            return $n;
        });
    }

    /** Calidad de un texto de feedback: vacia, breve (1 o 2 palabras) o concreta. */
    public static function calidadFeedback(?string $texto): string
    {
        $palabras = preg_split('/\s+/u', trim((string) $texto), -1, PREG_SPLIT_NO_EMPTY);
        $n = count($palabras);

        return $n === 0 ? 'vacia' : ($n <= 2 ? 'breve' : 'concreta');
    }
}
