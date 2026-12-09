<?php

class Modelo
{

    function inicializar($datos)
    {

        $query = new Query("

            SELECT COLUMN_NAME 
            FROM   information_schema.columns
            WHERE  table_name = '{$this->tabla}' 
            AND    table_schema = '". BBDD::$baseDatos ."';


        ");


        while($registro = $query->recuperar())
        {

            $campo_nuevo = $registro['COLUMN_NAME'];

            $this->$campo_nuevo = $datos[$campo_nuevo];

            $this->claves[$campo_nuevo] = $datos[$campo_nuevo];
    
        }

    }

    function eliminar($id)
    {
        $query = new Query("
            DELETE FROM {$this->tabla} WHERE id = ?;
        ", [(int) $id]);

        return $query->total;
    }


    function recuperar($id)
    {
        $query = new Query("
            SELECT *
            FROM {$this->tabla}
            WHERE id = ?;
        ", [(int) $id]);

        $registro = $query->recuperar();

        if (!$registro)
            return null;

        $this->inicializar($registro);

        return $registro;

    }

    function sincronizar_con_campo($id)
    {
        $this->recuperar($id);

        foreach($this->claves as $clave => $valor)
            Campo::val($clave,$valor);



    }



    //Los nombres de columna no pueden ir como parámetros: se validan contra un patrón seguro
    protected function validar_columnas($registro)
    {
        foreach(array_keys($registro) as $clave)
        {
            if (!preg_match('/^[a-z_][a-z0-9_]*$/i', $clave))
                throw new InvalidArgumentException("Nombre de columna no válido: {$clave}");
        }
    }


    function insertar($registro)
    {
        $this->validar_columnas($registro);

        $columnas   = array_keys($registro);
        $marcadores = array_fill(0, count($columnas), '?');

        $columnas[]   = 'fecha_alta';
        $marcadores[] = 'now()';
        $columnas[]   = 'ip_alta';
        $marcadores[] = '?';

        $valores   = array_values($registro);
        $valores[] = $_SERVER['SERVER_ADDR'] ?? '';

        $query = new Query("
            INSERT INTO {$this->tabla} (". implode(', ', $columnas) .")
            VALUES (". implode(', ', $marcadores) .");
        ", $valores);

        return $query->total ? $query->getLastInsertId() : 0;

    }


    function modificar($registro,$id)
    {
        $this->validar_columnas($registro);

        $updates = '';

        foreach(array_keys($registro) as $clave)
        {
            $updates .= " {$clave} = ?, ";
        }

        $valores   = array_values($registro);
        $valores[] = $_SERVER['SERVER_ADDR'] ?? '';
        $valores[] = (int) $id;

        $query = new Query("
            UPDATE {$this->tabla}

            SET {$updates}
                fecha_modi         = now()
                ,ip_modi            = ?

            WHERE id = ?
        ", $valores);

        return $query->total;
    }



    function listado($consulta=[])
    {
        $devolver = array();

        $select = is_null($consulta['select']) ? '*': $consulta['select'];
        $limit  = is_null($consulta['limit'])  ? ' ': "LIMIT {$consulta['limit']}";
        $offset = is_null($consulta['offset']) ? ' ': "OFFSET {$consulta['offset']}";

        $where = '';

        if(!is_null($consulta['where']))
        {
            foreach($consulta['where'] as $clave => $valor)
            {
                $where .= " AND {$clave} = '{$valor}' ";
            }
        }

        $query = new Query("
            SELECT COUNT(*) AS total_registros
            FROM {$this->tabla}
            WHERE 1 = 1 {$where}
        ");

        $registro = $query->recuperar();

        $devolver['total_registros'] = $registro['total_registros'];


        $query = new Query("
            SELECT {$select}
            FROM {$this->tabla}
            WHERE 1 = 1 {$where}
            {$limit}
            {$offset}
        ");
        
        $registros = array();
        while($registro = $query->recuperar())
        {
            $registros[$registro['id']] = $registro;

        }

        $devolver['registros'] = $registros;
        

        return $devolver;

    }

}