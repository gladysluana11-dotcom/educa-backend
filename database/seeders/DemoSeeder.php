<?php

namespace Database\Seeders;

use App\Models\Alumno;
use App\Models\Apoderado;
use App\Models\Asignacion;
use App\Models\Comunicado;
use App\Models\Cuota;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Grado;
use App\Models\Rol;
use App\Models\Seccion;
use App\Models\User;
use App\Services\AcademicoService;
use App\Services\MatriculaService;
use App\Services\PagoService;
use Illuminate\Database\Seeder;

/**
 * RN-20: datos de demostración FICTICIOS para pruebas (no corresponden a personas reales).
 * Usuarios de prueba (contraseña indicada):
 *  director@salesianinnova.edu.pe / Demo2026*      secretaria@... / Demo2026*      tesoreria@... / Demo2026*
 *  docente1@salesianinnova.edu.pe / Demo2026*      apoderado1@salesianinnova.edu.pe / Demo2026*
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Alumno::exists()) {
            return; // evita duplicar los datos de demostración
        }

        $rol = fn (string $n) => Rol::where('nombre', $n)->value('id');
        $admin = User::where('email', 'admin@salesianinnova.edu.pe')->first();

        foreach ([['director', Rol::DIRECTOR, 'Director (demo)'], ['secretaria', Rol::SECRETARIA, 'Secretaria (demo)'], ['tesoreria', Rol::TESORERO, 'Tesorero (demo)']] as [$u, $r, $n]) {
            User::create(['rol_id' => $rol($r), 'name' => $n, 'email' => "{$u}@salesianinnova.edu.pe", 'password' => 'Demo2026*', 'estado' => 'activo']);
        }

        // Docentes
        $docentes = [];
        foreach ([['70000001', 'Rosa', 'Quispe Mamani', 'Matemática'], ['70000002', 'Luis', 'Huamán Torres', 'Comunicación']] as $i => [$dni, $nom, $ape, $esp]) {
            $user = User::create(['rol_id' => $rol(Rol::DOCENTE), 'name' => "$nom $ape", 'email' => 'docente'.($i + 1).'@salesianinnova.edu.pe', 'password' => 'Demo2026*', 'estado' => 'activo']);
            $docentes[] = Docente::create(['user_id' => $user->id, 'dni' => $dni, 'nombres' => $nom, 'apellidos' => $ape, 'especialidad' => $esp, 'email' => $user->email, 'estado' => 'activo']);
        }

        // Sección de prueba: 1.er grado de Primaria, sección A
        $grado = Grado::whereHas('nivel', fn ($q) => $q->where('nombre', 'Primaria'))->where('orden', 1)->first();
        $seccion = Seccion::where('grado_id', $grado->id)->where('nombre', 'A')->first();
        $mat = Curso::where('nivel_id', $grado->nivel_id)->where('nombre', 'Matemática')->first();
        $com = Curso::where('nivel_id', $grado->nivel_id)->where('nombre', 'Comunicación')->first();
        $a1 = Asignacion::create(['docente_id' => $docentes[0]->id, 'curso_id' => $mat->id, 'seccion_id' => $seccion->id]);
        Asignacion::create(['docente_id' => $docentes[1]->id, 'curso_id' => $com->id, 'seccion_id' => $seccion->id]);
        $unidad = $a1->unidades()->create(['numero' => 1, 'titulo' => 'Números hasta el 100', 'fecha_inicio' => '2026-03-09', 'fecha_fin' => '2026-04-30']);
        $a1->unidades()->create(['numero' => 2, 'titulo' => 'Adición y sustracción', 'fecha_inicio' => '2026-05-04', 'fecha_fin' => '2026-06-30']);

        // Alumnos y apoderados ficticios
        $nombres = [
            ['Ana Lucía', 'Pérez Rojas', 'F'], ['Bruno', 'Condori Flores', 'M'], ['Camila', 'Ramos Díaz', 'F'],
            ['Diego', 'Mendoza Silva', 'M'], ['Elena', 'Vargas Ccama', 'F'], ['Fabio', 'Chávez Inga', 'M'],
        ];
        $matriculas = app(MatriculaService::class);
        $primerAlumno = null;
        foreach ($nombres as $i => [$nom, $ape, $sexo]) {
            $alumno = Alumno::create([
                'dni' => sprintf('8000%04d', $i + 1), 'nombres' => $nom, 'apellidos' => $ape,
                'fecha_nacimiento' => '2019-0'.(($i % 9) + 1).'-15', 'sexo' => $sexo, 'direccion' => 'Huaycán, Ate', 'estado' => 'activo',
            ]);
            $alumno->update(['codigo' => sprintf('A%d%05d', 2026, $alumno->id)]);
            [$apeP] = explode(' ', $ape);
            $apoderado = Apoderado::create([
                'dni' => sprintf('4000%04d', $i + 1), 'nombres' => 'Apoderado '.($i + 1), 'apellidos' => $apeP.' (demo)',
                'telefono' => '9000000'.sprintf('%02d', $i + 1), 'email' => 'apoderado'.($i + 1).'@salesianinnova.edu.pe',
            ]);
            $alumno->apoderados()->attach($apoderado->id, ['parentesco' => $i % 2 ? 'Padre' : 'Madre', 'es_responsable_pago' => true]);

            $m = $matriculas->registrar(['alumno_id' => $alumno->id, 'seccion_id' => $seccion->id, 'fecha' => '2026-02-20', 'tipo' => 'nueva'], $admin);
            $matriculas->confirmar($m);
            $primerAlumno ??= $alumno;
        }

        // Cuenta móvil del primer apoderado
        $apo1 = $primerAlumno->apoderados()->first();
        $userApo = User::create(['rol_id' => $rol(Rol::APODERADO), 'name' => $apo1->nombres.' '.$apo1->apellidos, 'email' => 'apoderado1@salesianinnova.edu.pe', 'password' => 'Demo2026*', 'estado' => 'activo']);
        $apo1->update(['user_id' => $userApo->id]);

        // Pagos de ejemplo: matrícula y pensión de marzo del primer alumno
        $cuotas = Cuota::whereHas('matricula', fn ($q) => $q->where('alumno_id', $primerAlumno->id))->orderBy('fecha_vencimiento')->orderBy('id')->take(2)->get();
        app(PagoService::class)->registrar([
            'alumno_id' => $primerAlumno->id, 'fecha' => '2026-03-10', 'medio' => 'efectivo', 'numero_operacion' => null,
            'observacion' => 'Pago de demostración', 'aplicaciones' => $cuotas->mapWithKeys(fn ($c) => [$c->id => $c->saldo])->all(),
        ], $admin);

        // Avance y comunicados de ejemplo
        app(AcademicoService::class)->registrarAvance($unidad, ['porcentaje' => 60, 'actividades' => 'Conteo y lectura de números; ejercicios en aula.', 'fecha' => '2026-04-10'], User::where('email', 'docente1@salesianinnova.edu.pe')->first());

        Comunicado::create(['user_id' => $admin->id, 'titulo' => 'Bienvenidos al año escolar 2026', 'contenido' => 'La comunidad educativa del Colegio Salesian Innova da la bienvenida a todas las familias. Las clases inician el 2 de marzo.', 'dirigido_a' => 'publico', 'publicado' => true, 'fecha_publicacion' => now()->subDays(10)]);
        Comunicado::create(['user_id' => $admin->id, 'titulo' => 'Reunión de padres de familia', 'contenido' => 'Se convoca a reunión de padres de familia el viernes a las 6:00 p. m. en el auditorio.', 'dirigido_a' => 'apoderados', 'publicado' => true, 'fecha_publicacion' => now()->subDays(2)]);
        Comunicado::create(['user_id' => $admin->id, 'titulo' => 'Entrega de planificación de unidades', 'contenido' => 'Se recuerda a los docentes registrar el avance de sus unidades didácticas cada semana.', 'dirigido_a' => 'docentes', 'publicado' => true, 'fecha_publicacion' => now()->subDay()]);
    }
}
