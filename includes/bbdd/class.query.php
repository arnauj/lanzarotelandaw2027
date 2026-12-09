<?php


    class Query{

        private mysqli $conexion;
        private $resultado = null;
        public int $total = 0;


        //Si se pasan $parametros, la consulta se ejecuta como sentencia preparada (marcadores ?)
        public function __construct(string $sql, array $parametros = [])
        {
            $this->conexion = BBDD::getInstancia()->getConexion();

            $this->resultado = $parametros
                ? $this->conexion->execute_query($sql, array_values($parametros))
                : $this->conexion->query($sql);

            if($this->resultado === false)
            {
                throw new Exception("Error en la consulta" . $this->conexion->error);
            }

            //Si es un Select, guardamos el número de registros

            if(gettype($this->resultado) == "boolean")
                $this->total = max(0, $this->conexion->affected_rows);
            elseif($this->resultado instanceof mysqli_result)
                $this->total = $this->resultado->num_rows;
            else
                $this->total = $this->resultado->affected_rows;

            return $this;
        }

        public function recuperar(){

            if (!$this->resultado instanceof mysqli_result)
            {
                return null;
            }

            $registro = $this->resultado->fetch_assoc();
            if ($registro == null)
            {
                $this->resultado->free();
                $this->resultado = null;
            }

            return $registro;
            
        }


        public function getLastInsertId(){
            return $this->conexion->insert_id;
        }


    }
