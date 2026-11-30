<?php

namespace Database\Seeders;

use App\Models\AnioEscolar;
use App\Models\Colegio;
use App\Models\ConceptoPago;
use App\Models\Curso;
use App\Models\Grado;
use App\Models\Nivel;
use App\Models\Seccion;
use App\Models\Tarifa;
use Illuminate\Database\Seeder;

/**
 * Configuración base del Colegio Salesian Innova: niveles, grados, secciones, cursos y tarifas de referencia.
 * Los montos son valores de referencia y deben ajustarse con Tesorería antes de la puesta en producción.
 */
class InstitucionSeeder extends Seeder
{
    public function run(): void
    {
        (Colegio::first() ?? new Colegio())->fill([
            'nombre' => 'Colegio Salesian Innova',
            'direccion' => 'Huaycán',
            'distrito' => 'Ate, Lima',
            'telefono' => '(01) 000-0000',
            'email' => 'informes@salesianinnova.edu.pe',
            'director' => 'Dirección General',
            'lema' => 'Educamos con innovación y valores',
            'mision' => 'Brindar una educación integral de calidad, centrada en valores y apoyada en la innovación tecnológica.',
            'vision' => 'Ser una institución educativa referente en Huaycán por su calidad académica y formación en valores.',
            'hora_ingreso_docente' => '07:30:00',
            'tolerancia_minutos' => 10,
        ])->save();

        $anio = AnioEscolar::updateOrCreate(['anio' => 2026], [
            'fecha_inicio' => '2026-03-02',
            'fecha_fin' => '2026-12-18',
            'estado' => 'activo',
        ]);

        $estructura = [
            ['Inicial', 1, ['3 años', '4 años', '5 años'], ['Comunicación', 'Matemática', 'Personal Social', 'Ciencia y Tecnología', 'Psicomotricidad']],
            ['Primaria', 2, ['1.er grado', '2.º grado', '3.er grado', '4.º grado', '5.º grado', '6.º grado'],
                ['Comunicación', 'Matemática', 'Personal Social', 'Ciencia y Tecnología', 'Arte y Cultura', 'Educación Física', 'Educación Religiosa', 'Inglés']],
            ['Secundaria', 3, ['1.er año', '2.º año', '3.er año', '4.º año', '5.º año'],
                ['Comunicación', 'Matemática', 'Ciencias Sociales', 'Ciencia y Tecnología', 'Desarrollo Personal, Ciudadanía y Cívica', 'Educación para el Trabajo', 'Inglés', 'Educación Física', 'Educación Religiosa']],
        ];

        foreach ($estructura as [$nombreNivel, $orden, $grados, $cursos]) {
            $nivel = Nivel::updateOrCreate(['nombre' => $nombreNivel], ['orden' => $orden]);
            foreach ($grados as $i => $g) {
                $grado = Grado::updateOrCreate(['nivel_id' => $nivel->id, 'nombre' => $g], ['orden' => $i + 1]);
                Seccion::updateOrCreate(
                    ['grado_id' => $grado->id, 'anio_escolar_id' => $anio->id, 'nombre' => 'A'],
                    ['vacantes' => $nombreNivel === 'Inicial' ? 20 : 30, 'turno' => 'manana']
                );
            }
            foreach ($cursos as $c) {
                Curso::updateOrCreate(['nivel_id' => $nivel->id, 'nombre' => $c], ['horas_semanales' => 4]);
            }
        }

        $matricula = ConceptoPago::updateOrCreate(['nombre' => 'Matrícula'], ['tipo' => 'matricula', 'descripcion' => 'Derecho de matrícula anual', 'activo' => true]);
        $pension = ConceptoPago::updateOrCreate(['nombre' => 'Pensión'], ['tipo' => 'pension', 'descripcion' => 'Pensión mensual de enseñanza', 'activo' => true]);

        // Tarifas de referencia (S/): matrícula en marzo; 10 pensiones de marzo a diciembre.
        $montos = ['Inicial' => [200, 250], 'Primaria' => [250, 300], 'Secundaria' => [280, 350]];
        foreach ($montos as $nombreNivel => [$mMat, $mPen]) {
            $nivelId = Nivel::where('nombre', $nombreNivel)->value('id');
            Tarifa::updateOrCreate(['anio_escolar_id' => $anio->id, 'nivel_id' => $nivelId, 'concepto_id' => $matricula->id],
                ['monto' => $mMat, 'numero_cuotas' => 1, 'mes_inicio' => 3, 'dia_vencimiento' => 15]);
            Tarifa::updateOrCreate(['anio_escolar_id' => $anio->id, 'nivel_id' => $nivelId, 'concepto_id' => $pension->id],
                ['monto' => $mPen, 'numero_cuotas' => 10, 'mes_inicio' => 3, 'dia_vencimiento' => 30]);
        }
    }
}
