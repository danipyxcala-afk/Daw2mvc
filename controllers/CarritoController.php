<?php
//daos
include_once(__DIR__ . "/../dao/HamburguesasDAO.php");
include_once(__DIR__ . "/../dao/ComplementosDAO.php");
include_once(__DIR__ . "/../dao/BebidasDAO.php");
include_once(__DIR__ . "/../dao/PostresDAO.php");
include_once(__DIR__ . "/../dao/CategoriasDAO.php");
include_once(__DIR__ . "/../dao/IngredientesDAO.php");
include_once(__DIR__ . "/../dao/OfertasDAO.php");
include_once(__DIR__ . "/../dao/PedidosDAO.php");


//modelos
include_once(__DIR__ . "/../modelos/Hamburguesas.php");
include_once(__DIR__ . "/../modelos/Complementos.php");
include_once(__DIR__ . "/../modelos/Bebidas.php");
include_once(__DIR__ . "/../modelos/Postres.php");
include_once(__DIR__ . "/../modelos/Categorias.php");
include_once(__DIR__ . "/../modelos/Ofertas.php");
include_once(__DIR__ . "/../modelos/Pedidos.php");
include_once(__DIR__ . "/../modelos/PedidoDetalle.php");
include_once(__DIR__ . "/../modelos/PedidoDetalleIngrediente.php");

class CarritoController
{
    public function index()
    {
        $lineas = $_SESSION['carrito'] ?? [];
        $totales = $this->calcularTotales($lineas);
        $subtotal = $totales['subtotal'];
        $iva = $totales['iva'];
        $envio = $totales['envio'];
        $descuento = $totales['descuento'];
        //nombres de las ofertas que se han aplicado, para enseñarlos en el resumen
        $ofertasAplicadas = $totales['ofertas'];
        $total = $totales['total'];

        $view = "views/carrito/carrito.php";
        include_once 'views/main.php';
    }

    public function cambiarCantidad()
    {
        $_SESSION['carrito'] = $_SESSION['carrito'] ?? [];
        $clave = $_POST['clave'] ?? null;
        $cantidad = $_POST['cantidad'] ?? null;
        if ($clave !== null && isset($_SESSION['carrito'][$clave])) {
            // Limitar la cantidad entre 1 y 99
            $cantidad = max(1, min(99, (int) $cantidad));
            $_SESSION['carrito'][$clave]['cantidad'] = $cantidad;
            $_SESSION['aviso'] = "Cantidad actualizada.";
        } else {
            $_SESSION['aviso'] = "No se pudo actualizar la cantidad.";
        }
        $this->redirigir("index.php?controller=carrito");
    }

    public function quitar()
    {

        $clave = $_POST['clave'] ?? null;
        if ($clave !== null && isset($_SESSION['carrito'][$clave])) {
            unset($_SESSION['carrito'][$clave]);
            $_SESSION['aviso'] = "Línea eliminada del carrito.";
        } else {
            $_SESSION['aviso'] = "No se pudo eliminar la línea del carrito.";
        }
        $this->redirigir("index.php?controller=carrito");
    }


    public function aplicarCodigo()
    {
        $codigo = trim($_POST['codigo'] ?? '');
        if ($this->buscarCodigo($codigo)) {
            $_SESSION['codigo'] = $codigo;
            $_SESSION['aviso'] = "Código promocional aplicado: $codigo";

        } else {
            $_SESSION['aviso'] = "Código promocional inválido o caducado: $codigo";
            unset($_SESSION['codigo']);

        }
        $this->redirigir("index.php?controller=carrito");
    }

    private function buscarCodigo($codigo)
    {
        foreach (OfertasDAO::getCodigosActivos() as $oferta) {
            // strcasecmp compara sin mirar mayúsculas: "uni10" vale igual que "UNI10"
            if (strcasecmp($oferta->getCodigo(), $codigo) === 0) {
                return $oferta;
            }
        }
        return null;
    }


    public function datosPago()
    {

        if (!isset($_SESSION['usuario'])) {
            $_SESSION['aviso'] = "Debes iniciar sesión para continuar con el pago.";
            $this->redirigir("index.php?controller=user&action=plogin");
        }
        if (!isset($_SESSION['carrito']) || count($_SESSION['carrito']) === 0) {
            $_SESSION['aviso'] = "El carrito está vacío. Añade productos antes de continuar con el pago.";
            $this->redirigir("index.php?controller=productos&action=carta");
        }

        $lineas = $_SESSION['carrito'];
        $totales = $this->calcularTotales($lineas);
        $subtotal = $totales['subtotal'];
        $iva = $totales['iva'];
        $envio = $totales['envio'];
        $descuento = $totales['descuento'];
        $metodosPago = $this->getMetodosPago();
        $total = $totales['total'];

        $usuario = $_SESSION['usuario'] ?? null;

        $view = "views/carrito/pago.php";
        include_once 'views/main.php';

    }

    //Guarda el pedido, sus líneas y sus ingredientes en la BD y redirige a la confirmación
    public function confirmar()
    {
        //comprobaciones iniciales para que se pueda confirmar el pedido, si no se cumplen no puede hacer el pedido

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirigir("index.php?controller=carrito");
        }
        if (!isset($_SESSION['usuario'])) {
            $_SESSION['aviso'] = "Debes iniciar sesión para continuar con el pago.";
            $this->redirigir("index.php?controller=user&action=plogin");
        }
        if (!isset($_SESSION['carrito']) || count($_SESSION['carrito']) === 0) {
            $_SESSION['aviso'] = "El carrito está vacío. Añade productos antes de continuar con el pago.";
            $this->redirigir("index.php?controller=productos&action=carta");
        }
        $metodoPago = $_POST['metodo_pago'] ?? null;
        if (!in_array($metodoPago, array_keys($this->getMetodosPago()))) {
            $_SESSION['aviso'] = "Método de pago inválido.";
            $this->redirigir("index.php?controller=carrito&action=datosPago");
        }

        $lineas = $_SESSION['carrito'];
        $totales = $this->calcularTotales($lineas);
        $subtotal = $totales['subtotal'] + $totales['iva'];
        $usuario = $_SESSION['usuario'];
        // se tiene que crear sin id porque lo asigna la bd
        //en efectivo se paga al recibirlo, asi que el pago queda pendiente
        $pedido = new Pedidos(null, $usuario->getId(), 'pendiente', null, $subtotal, $totales['descuento'], $totales['total'], $metodoPago, $metodoPago === 'efectivo' ? 'pendiente' : 'pagado');
        $pedidoId = PedidosDAO::insert($pedido);

        foreach ($lineas as $linea) {
            $detalle = new PedidoDetalle(null, $pedidoId, $linea['id'], $linea['nombre'], $linea['precio_unitario'], $linea['cantidad'], ($linea['precio_unitario'] * $linea['cantidad']));
            $detalleId = PedidosDAO::insertDetalle($detalle);
            foreach ($linea['quitados'] ?? [] as $quitado) {
                $ingrediente = new PedidoDetalleIngrediente(null, $detalleId, $quitado['id'], $quitado['nombre'], 0, 'quitado');
                PedidosDAO::insertIngredienteDetalle($ingrediente);
            }
            foreach ($linea['extras'] ?? [] as $extra) {
                $ingrediente = new PedidoDetalleIngrediente(null, $detalleId, $extra['id'], $extra['nombre'], $extra['precio_extra'], 'añadido');
                PedidosDAO::insertIngredienteDetalle($ingrediente);
            }
        }

        unset($_SESSION['carrito']);
        unset($_SESSION['codigo']);
        $_SESSION['aviso'] = "Pedido realizado correctamente!";

        $this->redirigir("index.php?controller=carrito&action=pedidoConfirmado&id=" . $pedidoId);
    }
    public function pedidoConfirmado()
    {
        if (!isset($_SESSION['usuario'])) {
            $_SESSION['aviso'] = "Debes iniciar sesión para continuar con el pago.";
            $this->redirigir("index.php?controller=user&action=plogin");
        }
        $id = (int) ($_GET['id'] ?? 0);
        $pedido = PedidosDAO::getById($id);
        // Si el pedido NO existe, O no es de este usuario → fuera
        if (!$pedido || $pedido->getUsuarioId() != $_SESSION['usuario']->getId()) {
            $_SESSION['aviso'] = "Pedido no encontrado.";
            $this->redirigir("index.php?controller=user&action=puser");
        }

        $detalles = [];

        foreach (PedidosDAO::getDetalle($pedido->getId()) as $linea) {

            $mods = array_filter(
                PedidosDAO::getIngredientesDetalle($linea->getId()),
                fn($i) => $i->getAccion() !== 'incluido'
            );

            $detalles[] = ['linea' => $linea, 'mods' => $mods];
        }

        $usuario = $_SESSION['usuario'] ?? null;
        $view = "views/carrito/confirmacion.php";
        include_once 'views/main.php';
    }

    private function calcularTotales($carrito)
    {
        $codigo = $_SESSION['codigo'] ?? null;
        $subtotal = 0;
        foreach ($carrito as $linea) {
            $subtotal += (float) $linea['precio_unitario'] * $linea['cantidad'];
        }
        $iva = $subtotal - ($subtotal / 1.10);
        // Envío gratis si el subtotal supera 50, de lo contrario 5
        $envio = $subtotal > 50 ? 0 : 5;
        $subtotal = $subtotal / 1.10;

        //primero las ofertas que se aplican solas (combo, 2x1 y descuento)
        $ofertas = $this->calcularOfertas($carrito);
        $descuento = $ofertas['descuento'];
        //el codigo promocional se aplica sobre lo que queda despues de las ofertas
        if (isset($codigo)) {
            $oferta = $this->buscarCodigo($codigo);
            if ($oferta) {
                $descuento += ($subtotal + $iva - $descuento) * $oferta->getValor() / 100;
            }
        }

        $total = $subtotal + $iva + $envio - $descuento;

        return [
            'subtotal' => $subtotal,
            'iva' => $iva,
            'envio' => $envio,
            'descuento' => $descuento,
            'ofertas' => $ofertas['aplicadas'],
            'total' => $total
        ];
    }

    //descuento de las ofertas que se aplican solas; cada unidad entra en una sola oferta
    //getActivas las da en orden: primero combos, luego 2x1 y luego descuentos
    private function calcularOfertas($carrito)
    {
        //unidades de cada producto en el carrito, sumando las lineas con distintos extras
        $unidades = [];
        foreach ($carrito as $linea) {
            $unidades[$linea['id']] = ($unidades[$linea['id']] ?? 0) + $linea['cantidad'];
        }

        $descuento = 0;
        $aplicadas = [];
        foreach (OfertasDAO::getActivas() as $oferta) {
            $productos = OfertasDAO::getProductosByOferta($oferta->getId());
            $descuentoOferta = 0;

            //COMBO: cuantos menus completos hay (el producto que menos unidades tenga manda)
            if ($oferta->getTipo() === 'combo' && count($productos) > 0) {
                $menus = PHP_INT_MAX;
                foreach ($productos as $producto) {
                    $menus = min($menus, $unidades[$producto['id']] ?? 0);
                }
                $precioSuelto = array_sum(array_column($productos, 'precio'));
                if ($menus > 0 && $precioSuelto > $oferta->getValor()) {
                    $descuentoOferta = $menus * ($precioSuelto - $oferta->getValor());
                    //las unidades usadas en los menus ya no entran en otras ofertas
                    foreach ($productos as $producto) {
                        $unidades[$producto['id']] -= $menus;
                    }
                }
            }

            //2x1: de cada dos unidades del mismo producto una es gratis (floor redondea hacia abajo)
            if ($oferta->getTipo() === '2x1') {
                foreach ($productos as $producto) {
                    $gratis = floor(($unidades[$producto['id']] ?? 0) / 2);
                    if ($gratis > 0) {
                        $descuentoOferta += $gratis * $producto['precio'];
                        $unidades[$producto['id']] -= $gratis * 2;
                    }
                }
            }

            //DESCUENTO: el porcentaje sobre el precio de las unidades que quedan (los extras no tienen descuento)
            if ($oferta->getTipo() === 'descuento') {
                foreach ($productos as $producto) {
                    $cuantas = $unidades[$producto['id']] ?? 0;
                    $descuentoOferta += $cuantas * $producto['precio'] * $oferta->getValor() / 100;
                }
            }

            if ($descuentoOferta > 0) {
                $descuento += $descuentoOferta;
                $aplicadas[] = $oferta->getNombre();
            }
        }
        return ['descuento' => $descuento, 'aplicadas' => $aplicadas];
    }
    public function getMetodosPago()
    {
        return [
            'tarjeta' => 'Tarjeta',
            'efectivo' => 'Efectivo al recibir el pedido',
            'bizum' => 'Bizum',
        ];
    }

    private function redirigir($ruta)
    {
        header("Location: " . url . $ruta);
        exit();
    }
}
