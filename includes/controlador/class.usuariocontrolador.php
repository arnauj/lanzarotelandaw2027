<?php

class UsuarioControlador
{



    static function pintar()
    {
        $contenido = '';
        
        switch(Campo::val('oper'))
        {
            case 'cons':
                
                $contenido = self::cons();
            break;
            case 'modi':
                $contenido = self::modi();
            break;
            case 'baja':
                $contenido = self::baja();
            break;
            case 'alta':
                $contenido = self::alta();
            break;
            default:
                $contenido = self::listado();
            break;


        }



        return $contenido;
    }


    static function inicializar_elementos()
    {
        $paso               = new Hidden(['nombre' => 'paso']);
        $identificador      = new Hidden(['nombre' => 'id']);
        $nombre             = new Text(['nombre'=>'nombre']);
        $apellido1          = new Text(['nombre'=>'apellido1']);
        $apellido2          = new Text(['nombre'=>'apellido2']);
        $email              = new Email(['nombre'=>'email']);
        $fecha_nacimiento   = new Date(['nombre'=>'fecha_nacimiento']);

        Formulario::cargar_elemento($paso);
        Formulario::cargar_elemento($identificador);
        Formulario::cargar_elemento($nombre);
        Formulario::cargar_elemento($apellido1);
        Formulario::cargar_elemento($apellido2);
        Formulario::cargar_elemento($email);
        Formulario::cargar_elemento($fecha_nacimiento);
    }

    static function cons()
    {
        define("OPERACION", 'Consulta');

        $usuario = new Usuario();
        
        $registro = $usuario->recuperar(Campo::val('id'));

        Formulario::sincro__form_bbdd($registro);

    
        self::inicializar_elementos();

        Formulario::disabled(" disabled=\"disabled\" ");


        Formulario::cabecera(Template::volver('/usuarios/listado/0', OPERACION ." de usuarios"));
        

        return Formulario::pintar('/usuarios/'.Campo::val('oper'));

    }
    static function modi()
    {
        define("OPERACION", Idioma::lit('modificacion'));

        $id = (string) Campo::val('id');

        if (!ctype_digit($id))
            self::redirigir_listado();

        $usuario  = new Usuario();
        $registro = $usuario->recuperar($id);

        if (!$registro)
            self::redirigir_listado();

        self::inicializar_elementos();

        $boton_enviar  = true;
        $mensaje_exito = false;

        if (self::enviado())
        {
            //Se validan y guardan los valores enviados
            if (!Formulario::validacion())
            {
                $usuario->modificar([
                     'nombre'           => Campo::val('nombre')
                    ,'apellido1'        => Campo::val('apellido1')
                    ,'apellido2'        => Campo::val('apellido2')
                    ,'fecha_nacimiento' => Campo::val('fecha_nacimiento')
                    ,'email'            => Campo::val('email')
                ], $id);

                $boton_enviar  = false;
                $mensaje_exito = true;

                Formulario::disabled(" disabled=\"disabled\" ");
            }
        }
        else
        {
            //Primera carga: el formulario se rellena con los datos de BBDD
            Formulario::sincro__form_bbdd($registro);
        }

        Campo::val('paso', 1);

        Formulario::cabecera(Template::volver('/usuarios/listado/0', OPERACION ." de usuarios"));

        return Formulario::pintar('/usuarios/modi/'.$id, $boton_enviar, $mensaje_exito);
    }
    //El formulario se ha enviado (POST con paso=1)
    static function enviado(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && Campo::val('paso') == '1';
    }


    static function redirigir_listado()
    {
        ob_clean();
        header("Location: /usuarios/listado/0");
        exit;
    }


    static function baja()
    {
        define("OPERACION", Idioma::lit('eliminacion'));

        $id = (string) Campo::val('id');

        if (!ctype_digit($id))
            self::redirigir_listado();

        $usuario  = new Usuario();
        $registro = $usuario->recuperar($id);

        if (!$registro)
            self::redirigir_listado();

        if (self::enviado())
        {
            $usuario->eliminar($id);
            self::redirigir_listado();
        }

        //Se muestran siempre los datos de BBDD, no los enviados
        Formulario::sincro__form_bbdd($registro);

        self::inicializar_elementos();

        Formulario::disabled(" disabled=\"disabled\" ");

        Campo::val('paso', 1);

        Formulario::cabecera(
            Template::volver('/usuarios/listado/0', OPERACION ." de usuarios")
            . "
            <div class=\"alert theme-warning mb-5 mt-5\" role=\"alert\">
                <p>". htmlspecialchars(Idioma::lit('confirmar_baja'), ENT_QUOTES, 'UTF-8') ."</p>
            </div>
            "
        );

        return Formulario::pintar('/usuarios/baja/'.$id, true);
    }


    static function alta()
    {
        define("OPERACION", Idioma::lit('alta'));

        self::inicializar_elementos();

        $boton_enviar  = true;
        $mensaje_exito = false;

        if (self::enviado())
        {
            if (!Formulario::validacion())
            {
                $usuario = new Usuario();

                $usuario->insertar([
                     'nombre'           => Campo::val('nombre')
                    ,'apellido1'        => Campo::val('apellido1')
                    ,'apellido2'        => Campo::val('apellido2')
                    ,'fecha_nacimiento' => Campo::val('fecha_nacimiento')
                    ,'email'            => Campo::val('email')
                ]);

                $boton_enviar  = false;
                $mensaje_exito = true;

                Formulario::disabled(" disabled=\"disabled\" ");
            }
        }

        Campo::val('paso', 1);

        Formulario::cabecera(Template::volver('/usuarios/listado/0', OPERACION ." de usuarios"));

        return Formulario::pintar('/usuarios/alta', $boton_enviar, $mensaje_exito);
    }
    static function listado()
    {
        $contenido = '';

        $usuario = new Usuario();


        $datos_usuarios = $usuario->listado([
            'limit'  => TOTAL_PAGINAS_LISTADO
            ,'offset' => Campo::val('pagina') * TOTAL_PAGINAS_LISTADO

        ]);

        $registros       = $datos_usuarios['registros'];
        $total_registros = $datos_usuarios['total_registros'];

                

        $contenido = "
            <a href=\"/usuarios/alta\" class=\"theme-primary btn-solid btn-styled\">
                ". Idioma::lit('alta_usuario') ." <i class=\"bi bi-plus-lg\"></i>
            </a>
            
            <table style=\"margin-top:15px\" class=\"table\">
                <thead>
                    <tr>
                        <th scope=\"col\">#</th>
                        <th scope=\"col\">ID</th>
                        <th scope=\"col\">". Idioma::lit('nombre') ."</th>
                        <th scope=\"col\">". Idioma::lit('apellido1') ."</th>
                        <th scope=\"col\">". Idioma::lit('apellido2') ."</th>
                        <th scope=\"col\">". Idioma::lit('fecha_nacimiento') ."</th>
                        <th scope=\"col\">". Idioma::lit('email') ."</th>
                    </tr>
                </thead>
                <tbody>
        ";




        foreach($registros as $id => $registro)
        {

            $modificacion = "<a class=\"btn-solid theme-primary\" href=\"/usuarios/modi/{$registro['id']}\"><i class=\"bi bi-pencil-square\"></i></a>";
            $baja         = "<a class=\"btn-solid theme-danger\" href=\"/usuarios/baja/{$registro['id']}\"><i class=\"bi bi-trash\"></i></a>";
            $consultar    = "<a class=\"btn-solid theme-primary\" href=\"/usuarios/cons/{$registro['id']}\"><i class=\"bi bi-search\"></i></a>";

            $contenido .= "
                <tr>
                    <td>{$consultar} {$modificacion} {$baja}</td>
                    <td>".$registro['id']."</td>
                    <td>".$registro['nombre']."</td>
                    <td>".$registro['apellido1']."</td>
                    <td>".$registro['apellido2']."</td>
                    <td>".formato_DDMMAAAA($registro['fecha_nacimiento'])."</td>
                    <td>".$registro['email']."</td>
                </tr>
            
            
            ";
            
        }

        $url_anterior = '';
        if (Campo::val('pagina') != "0")
        {   $pagina_anterior = Campo::val('pagina') - 1;
            $url_anterior = "<li class=\"page-item\"><a class=\"page-link\" href=\"/usuarios/listado/{$pagina_anterior}\">".Idioma::lit('anterior')."</a></li>";
        }



        $url_siguiente = '';

        if($total_registros > ((Campo::val('pagina') + 1) * TOTAL_PAGINAS_LISTADO))
        {
            $pagina_siguiente = Campo::val('pagina') + 1;
            $url_siguiente = "<li class=\"page-item\"><a class=\"page-link\" href=\"/usuarios/listado/{$pagina_siguiente}\">".Idioma::lit('siguiente')."</a></li>";
        }


        $contenido .= "
            </tbody>
        </table>
        <nav aria-label=\"Page navigation example\">
        <ul class=\"pagination\">
            {$url_anterior}
            {$url_siguiente}
            
        </ul>
        </nav>
        ";

        return $contenido;
        
    }


}