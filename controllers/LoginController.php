<?php

namespace Controllers;

use MVC\Router;
use Classes\Email;
use Model\Usuario;

class LoginController {
    public static function login(Router $router) {
        $alertas = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $usuario = new Usuario($_POST);

            $alertas = $usuario->validarLogin();

            if (empty($alertas)) {
                //Verificar si el usuario existe
                $usuario = Usuario::where('email', $usuario->email);
                if (!$usuario || !$usuario->confirmado) {
                    Usuario::setAlerta('error', 'El usuario no existe o no esta confirmado');
                } else {
                    if (password_verify($_POST['password'], $usuario->password)) {
                        session_start();
                        $_SESSION['id'] = $usuario->id; 
                        $_SESSION['nombre'] = $usuario->nombre; 
                        $_SESSION['email'] = $usuario->email; 
                        $_SESSION['login'] = true;

                        header('Location: /dashboard');
                    } else {
                        Usuario::setAlerta('error', 'Password Incorrecto');
                    }
                }
            }
        }

        $alertas = Usuario::getAlertas();
        $router->render('auth/login', [
            'titulo' => 'Iniciar Sesión',
            'alertas' => $alertas
        ]);
    }
    
    public static function logout() {
        session_start();
        $_SESSION = [];
        header('Location: /');
    }   

    public static function crear(Router $router) {
        $usuario = new Usuario;
        $alertas = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $usuario->sincronizar($_POST);
            $alertas = $usuario->validarUsuarios();
            $existeUsuario = Usuario::where('email', $usuario->email);

            if (!empty($alertas)) {
                if ($existeUsuario) {
                    Usuario::setAlerta('error', 'El Email ya esta registrado');
                    $alertas = Usuario::getAlertas();
                }
            } else {
                //Eliminar password2
                unset($usuario->password2);
                //Hashear el password
                $usuario->hashPassword();
                //Generar Token
                $usuario->crearToken();
                
                $resultado = $usuario->guardar();

                $email = new Email($usuario->email, $usuario->nombre, $usuario->token);

                $email->enviarConfirmacion();
                if ($resultado) {
                    header('Location: /mensaje');
                }
            }
        
        }
        
        $router->render('auth/crear', [
            'titulo' => 'Crear Cuenta',
            'usuario' => $usuario,
            'alertas' => $alertas,
        ]);
    }

    public static function olvide(Router $router) {
        $alertas = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $usuario = new Usuario($_POST);
            $alertas = $usuario->validarEmail();

            if (empty($alertas)) {
                $usuario = Usuario::where('email', $usuario->email);
                
                if ($usuario && $usuario->confirmado) {
                    $usuario->crearToken();
                    unset($usuario->password2);

                    $email = new Email($usuario->email, $usuario->nombre, $usuario->token);
                    $email->enviarInstrucciones();
                    
                    $usuario->guardar();

                    Usuario::setAlerta('exito', 'hemos enviado las instrucciones a tu email');
        
                } else {
                    Usuario::setAlerta('error', 'El Usario no existe o no esta confirmado');
                }
            }
        }
        $alertas = Usuario::getAlertas();
        $router->render('auth/olvide', [
            'titulo' => 'Olvide mi Password',
            'alertas' => $alertas,
        ]);
    }

    public static function restablecer(Router $router) {
        $token = s($_GET['token']);
        if (!$token) header('Location: /');
        $m = true;
        //Encontrar
        $usuario = Usuario::where('token', $token);

        if (empty($usuario)) {
            $m = false;
            Usuario::setAlerta('error', 'El token no es válido');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $usuario->sincronizar($_POST);
            //valido
            $alertas = $usuario->validarPassword();
            if (empty($alertas)) {
                //Hash
                $usuario->hashPassword();
                unset($usuario->password2);

                $usuario->token = "";
                $resultado = $usuario->guardar();
                if ($resultado) {
                    header('Location: /');
                }
                debuguear($usuario);
            }
        }
        $alertas = Usuario::getAlertas();
        $router->render('auth/restablecer', [
            'titulo' => 'Restablecer',
            'alertas' => $alertas,
            'mostrar' => $m
        ]);
    }

    public static function mensaje(Router $router) {
        
        $router->render('auth/mensaje', [
            'titulo' => 'Mensaje',

        ]);
    }

    public static function confirmar(Router $router) {
        $token = s($_GET['token']);

        if (!$token) header('Location: /');
        
        $usuario = Usuario::where('token', $token);
        if (!$usuario) {
            Usuario::setAlerta('error', 'Token No Válido');
        } else {
            $usuario->confirmado = 1;
            $usuario->token = "";
            unset($usuario->password2);
            $usuario->guardar();
            Usuario::setAlerta('exito', 'Usuario Confirmado');
        }

        $alertas = Usuario::getAlertas();
        $router->render('auth/confirmar', [
            'titulo' => 'Confirmar',
            'alertas' => $alertas

        ]);
    }
}