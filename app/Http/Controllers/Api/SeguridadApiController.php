<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondeJson;
use App\Http\Controllers\Controller;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\User;
use App\Services\AuditoriaService;
use App\Services\UsuarioService;
use Illuminate\Http\Request;

class SeguridadApiController extends Controller
{
    use RespondeJson;

    public function __construct(
        private UsuarioService $usuarios,
        private AuditoriaService $auditoria,
    ) {}

    public function index(Request $request)
    {
        $p = $this->usuarios->listar($request);

        return $this->paginado($p, fn (User $usuario) => self::filaUsuario($usuario));
    }

    public function store(Request $request)
    {
        return $this->ok(self::filaUsuario($this->usuarios->crear($request)), 'Usuario registrado.', status: 201);
    }

    public function update(Request $request, User $usuario)
    {
        return $this->ok(self::filaUsuario($this->usuarios->actualizar($request, $usuario)), 'Usuario actualizado.');
    }

    public function roles()
    {
        $roles = Rol::with('permisos')->orderBy('nombre')->get()->map(fn (Rol $rol) => [
            'id' => $rol->id,
            'nombre' => $rol->nombre,
            'descripcion' => $rol->descripcion,
            'permisos' => $rol->permisos->pluck('clave')->values(),
        ])->values();
        $permisos = Permiso::orderBy('modulo')->orderBy('clave')->get(['clave', 'modulo', 'descripcion']);

        return $this->ok(['roles' => $roles, 'permisos' => $permisos]);
    }

    public function auditoria(Request $request)
    {
        $p = $this->auditoria->buscar($request);

        return $this->paginado($p, fn ($registro) => [
            'id' => $registro->id,
            'fecha' => $registro->created_at?->toIso8601String(),
            'usuario' => $registro->usuario?->name ?? 'Sistema',
            'modulo' => $registro->modulo,
            'accion' => $registro->accion,
            'entidad' => $registro->entidad,
            'entidad_id' => $registro->entidad_id,
            'detalle' => $registro->detalle,
            'ip' => $registro->ip,
        ]);
    }

    public function modulosAuditoria()
    {
        return $this->ok($this->auditoria->modulos());
    }

    private static function filaUsuario(User $usuario): array
    {
        return [
            'id' => $usuario->id,
            'name' => $usuario->name,
            'email' => $usuario->email,
            'rol_id' => $usuario->rol_id,
            'rol' => $usuario->rol?->nombre,
            'estado' => $usuario->estado,
            'ultimo_acceso' => $usuario->ultimo_acceso?->format('d/m/Y H:i'),
            'bloqueado' => $usuario->bloqueado_hasta?->isFuture() ?? false,
            'bloqueado_hasta' => $usuario->bloqueado_hasta?->toIso8601String(),
        ];
    }
}
