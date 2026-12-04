<?php

declare(strict_types=1);

/**
 * Rutas de la app web. Acceso: 'publico', 'invitado' (sin sesión) o lista de roles.
 * Los roles de cada sección salen de Menu.php (una sola fuente de verdad).
 */

use App\Http\Controllers\AccesoController;
use App\Http\Controllers\AvanceController;
use App\Http\Controllers\AvisosController;
use App\Http\Controllers\ConsumoController;
use App\Http\Controllers\CuentaController;
use App\Http\Controllers\CursosController;
use App\Http\Controllers\GruposController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\MedidorController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\RecuperacionController;
use App\Http\Controllers\ReportesController;
use App\Http\Controllers\RespaldosController;
use App\Http\Controllers\RetosController;
use App\Http\Controllers\UsuariosController;
use App\Support\Menu;
use App\Http\Router;
use App\Services\Sesion;

return static function (Router $r): void {
    $todos = Sesion::ROLES_WEB;

    // ---------------------------------------------------------------- cuenta
    $r->get('/', [AccesoController::class, 'raiz'], 'publico');
    $r->get('/login', [AccesoController::class, 'formulario'], 'invitado');
    $r->post('/login', [AccesoController::class, 'entrar'], 'invitado');
    $r->post('/salir', [AccesoController::class, 'salir'], $todos);
    // Google: "publico" porque sirve para entrar, solicitar cuenta y, con sesión, vincular (el controlador decide)
    $r->get('/auth/google', [AccesoController::class, 'google'], 'publico');
    $r->get('/auth/google/regreso', [AccesoController::class, 'googleRegreso'], 'publico');

    $r->get('/solicitar-cuenta', [CuentaController::class, 'formularioSolicitud'], 'invitado');
    $r->post('/solicitar-cuenta', [CuentaController::class, 'solicitar'], 'invitado');
    $r->get('/solicitar-cuenta/google', [CuentaController::class, 'formularioGoogle'], 'invitado');
    $r->post('/solicitar-cuenta/google', [CuentaController::class, 'solicitarConGoogle'], 'invitado');
    $r->get('/solicitud-enviada', [CuentaController::class, 'solicitudEnviada'], 'invitado');

    $r->get('/recuperar', [RecuperacionController::class, 'paso1'], 'invitado');
    $r->post('/recuperar', [RecuperacionController::class, 'enviarCorreo'], 'invitado');
    $r->get('/recuperar/codigo', [RecuperacionController::class, 'pasoCodigo'], 'invitado');
    $r->post('/recuperar/codigo', [RecuperacionController::class, 'validarCodigo'], 'invitado');
    $r->post('/recuperar/reenviar', [RecuperacionController::class, 'reenviarCodigo'], 'invitado');
    $r->get('/recuperar/nueva', [RecuperacionController::class, 'paso3'], 'invitado');
    $r->post('/recuperar/nueva', [RecuperacionController::class, 'guardarNueva'], 'invitado');

    $r->get('/perfil', [PerfilController::class, 'ver'], $todos);
    $r->post('/perfil/datos', [PerfilController::class, 'guardarDatos'], $todos);
    $r->post('/perfil/google/desvincular', [PerfilController::class, 'desvincularGoogle'], $todos);
    $r->post('/perfil/contrasena', [PerfilController::class, 'cambiarContrasena'], $todos);

    // ---------------------------------------------------------------- inicio
    $r->get('/inicio', [InicioController::class, 'inicio'], Menu::roles('inicio'));

    // --------------------------------------------------------------- consumo
    $r->get('/consumo/desglose-carga', [ConsumoController::class, 'desglose'], Menu::roles('desglose'));
    $r->get('/consumo/recibos-cfe', [ConsumoController::class, 'recibos'], Menu::roles('recibos'));

    // ---------------------------------------------------------------- medidor
    $r->get('/lecturas-medidor', [MedidorController::class, 'lecturas'], Menu::roles('lecturas-medidor'));
    $r->get('/alertas', [MedidorController::class, 'alertas'], Menu::roles('alertas'));
    $r->post('/alertas/{id}/vista', [MedidorController::class, 'marcarVista'], Menu::roles('alertas'));
    $r->post('/alertas/vistas', [MedidorController::class, 'marcarTodasVistas'], Menu::roles('alertas'));
    $r->get('/umbrales', [MedidorController::class, 'umbrales'], Menu::roles('umbrales'));
    $r->post('/umbrales', [MedidorController::class, 'guardarUmbrales'], Menu::roles('umbrales'));

    // ---------------------------------------------------------------- reportes
    $reportes = Menu::roles('reportes');
    $r->get('/reportes', [ReportesController::class, 'index'], $reportes);
    $r->get('/reportes/estadisticas', [ReportesController::class, 'estadisticas'], $reportes);
    $r->get('/reportes/{id}', [ReportesController::class, 'ver'], $reportes);
    $r->get('/reportes/{id}/foto', [ReportesController::class, 'foto'], $reportes);
    $r->post('/reportes/{id}/estatus', [ReportesController::class, 'cambiarEstatus'], $reportes);

    // ------------------------------------------------------ recurso pedagógico
    $docente = Menu::roles('grupos');
    $r->get('/grupos', [GruposController::class, 'index'], $docente);
    $r->post('/grupos', [GruposController::class, 'crear'], $docente);
    $r->get('/grupos/{id}', [GruposController::class, 'ver'], $docente);
    $r->post('/grupos/{id}/editar', [GruposController::class, 'actualizar'], $docente);
    $r->post('/grupos/{id}/activo', [GruposController::class, 'activo'], $docente);
    $r->post('/grupos/{id}/codigo', [GruposController::class, 'codigo'], $docente);
    $r->post('/grupos/{id}/alumnos/{alumnoId}/quitar', [GruposController::class, 'quitarAlumno'], $docente);

    $cursos = Menu::roles('cursos');
    $r->get('/cursos', [CursosController::class, 'index'], $cursos);
    $r->post('/cursos', [CursosController::class, 'crear'], $cursos);
    $r->get('/cursos/{id}', [CursosController::class, 'ver'], $cursos);
    $r->post('/cursos/{id}/datos', [CursosController::class, 'actualizar'], $cursos);
    $r->post('/cursos/{id}/eliminar', [CursosController::class, 'eliminar'], $cursos);
    $r->post('/cursos/{id}/publicar', [CursosController::class, 'publicar'], $cursos);
    $r->post('/cursos/{id}/borrador', [CursosController::class, 'borrador'], $cursos);
    $r->get('/cursos/imagenes/{archivo}', [CursosController::class, 'imagen'], $cursos);
    $r->get('/cursos/{id}/evaluacion', [CursosController::class, 'evaluacion'], $cursos);
    $r->post('/cursos/{id}/evaluacion/preguntas', [CursosController::class, 'guardarPregunta'], $cursos);
    $r->post('/cursos/{id}/evaluacion/preguntas/{pid}', [CursosController::class, 'guardarPregunta'], $cursos);
    $r->post('/cursos/{id}/evaluacion/preguntas/{pid}/eliminar', [CursosController::class, 'eliminarPregunta'], $cursos);
    $r->post('/cursos/{id}/lecciones', [CursosController::class, 'crearLeccion'], $cursos);
    $r->get('/cursos/{id}/lecciones/{lid}', [CursosController::class, 'leccion'], $cursos);
    $r->post('/cursos/{id}/lecciones/{lid}', [CursosController::class, 'actualizarLeccion'], $cursos);
    $r->post('/cursos/{id}/lecciones/{lid}/eliminar', [CursosController::class, 'eliminarLeccion'], $cursos);
    $r->post('/cursos/{id}/lecciones/{lid}/mover', [CursosController::class, 'moverLeccion'], $cursos);
    $r->post('/cursos/{id}/lecciones/{lid}/repaso', [CursosController::class, 'guardarRepaso'], $cursos);
    $r->post('/cursos/{id}/lecciones/{lid}/repaso/eliminar', [CursosController::class, 'eliminarRepaso'], $cursos);
    $r->post('/cursos/{id}/lecciones/{lid}/imagenes', [CursosController::class, 'subirImagen'], $cursos);

    $retos = Menu::roles('retos');
    $r->get('/retos', [RetosController::class, 'index'], $retos);
    $r->post('/retos', [RetosController::class, 'crear'], $retos);
    $r->get('/retos/validar', [RetosController::class, 'validar'], $retos);
    $r->post('/retos/validar', [RetosController::class, 'validarVarios'], $retos);
    $r->get('/retos/envios/{id}/foto', [RetosController::class, 'foto'], $retos);
    $r->post('/retos/envios/{id}/validar', [RetosController::class, 'validarUno'], $retos);
    $r->post('/retos/envios/{id}/rechazar', [RetosController::class, 'rechazar'], $retos);
    $r->get('/retos/{id}', [RetosController::class, 'ver'], $retos);
    $r->post('/retos/{id}/datos', [RetosController::class, 'actualizar'], $retos);
    $r->post('/retos/{id}/fecha-limite', [RetosController::class, 'fechaLimite'], $retos);
    $r->post('/retos/{id}/eliminar', [RetosController::class, 'eliminar'], $retos);
    $r->post('/retos/{id}/publicar', [RetosController::class, 'publicar'], $retos);
    $r->post('/retos/{id}/borrador', [RetosController::class, 'borrador'], $retos);

    $r->get('/avance', [AvanceController::class, 'index'], Menu::roles('avance'));
    $r->get('/avance/grupos/{id}', [AvanceController::class, 'grupo'], Menu::roles('avance'));

    // ------------------------------------------------------------------ avisos
    $r->post('/avisos/{id}/abrir', [AvisosController::class, 'abrir'], $todos);
    $r->post('/avisos/leer-todos', [AvisosController::class, 'leerTodos'], $todos);

    // ------------------------------------------------------- administración
    $admin = Menu::roles('usuarios');
    $r->get('/usuarios', [UsuariosController::class, 'index'], $admin);
    $r->get('/usuarios/solicitudes', [UsuariosController::class, 'solicitudes'], Menu::roles('solicitudes'));
    $r->post('/usuarios/{id}/estado', [UsuariosController::class, 'cambiarEstado'], $admin);
    $r->post('/usuarios/{id}/aceptar', [UsuariosController::class, 'aceptar'], Menu::roles('solicitudes'));
    $r->post('/usuarios/{id}/rechazar', [UsuariosController::class, 'rechazar'], Menu::roles('solicitudes'));
    $r->get('/respaldos', [RespaldosController::class, 'index'], Menu::roles('respaldos'));
    $r->post('/respaldos/restaurar', [RespaldosController::class, 'restaurar'], Menu::roles('respaldos'));
};
