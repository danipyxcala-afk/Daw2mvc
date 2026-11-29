<?php
//daos
include_once(__DIR__ . "/../dao/OfertasDAO.php");

//modelos
include_once(__DIR__ . "/../modelos/Ofertas.php");

class OfertasController
{
    private const CANTIDAD_MAXIMA = 99;

    //pagina de ofertas: las activas y en fechas, cada una con sus productos
    public function index()
    {
        $ofertas = OfertasDAO::getActivas();
        //los productos de cada oferta, guardados por el id de la oferta
        $productosOferta = [];
        foreach ($ofertas as $oferta) {
            $productosOferta[$oferta->getId()] = OfertasDAO::getProductosByOferta($oferta->getId());
        }

        $view = "views/ofertas/index.php";
        include_once 'views/main.php';
    }

    //boton de una oferta: mete sus productos en el carrito como lineas normales
    public function anadir()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirigir("index.php?controller=ofertas");
        }
        $ofertaId = (int) ($_POST['oferta_id'] ?? 0);
        $productoId = (int) ($_POST['producto_id'] ?? 0);

        //buscar la oferta entre las activas, asi no se puede añadir una caducada
        $oferta = null;
        foreach (OfertasDAO::getActivas() as $activa) {
            if ((int) $activa->getId() === $ofertaId) {
                $oferta = $activa;
            }
        }
        if (!$oferta) {
            $_SESSION['aviso'] = "Esa oferta ya no está disponible.";
            $this->redirigir("index.php?controller=ofertas");
        }

        $productos = OfertasDAO::getProductosByOferta($ofertaId);
        //cuenta las lineas añadidas, para avisar si no se ha añadido nada
        $anadidos = 0;
        //el combo lleva uno de cada producto
        if ($oferta->getTipo() === 'combo') {
            foreach ($productos as $producto) {
                $this->anadirLinea($producto, 1);
                $anadidos++;
            }
        }
        //el 2x1 mete dos del producto elegido (tiene que ser de la oferta)
        if ($oferta->getTipo() === '2x1') {
            foreach ($productos as $producto) {
                if ((int) $producto['id'] === $productoId) {
                    $this->anadirLinea($producto, 2);
                    $anadidos++;
                }
            }
        }
        if ($anadidos === 0) {
            $_SESSION['aviso'] = "No se ha podido añadir esa oferta.";
            $this->redirigir("index.php?controller=ofertas");
        }

        $_SESSION['aviso'] = "Oferta añadida al carrito: " . $oferta->getNombre();
        $this->redirigir("index.php?controller=carrito");
    }

    //añade un producto sin extras ni quitados; la clave es la misma que en la carta, asi se junta si ya estaba
    private function anadirLinea($producto, $cantidad)
    {
        if (!isset($_SESSION['carrito'])) {
            $_SESSION['carrito'] = [];
        }
        $clave = $producto['id'] . '-e-q';
        if (isset($_SESSION['carrito'][$clave])) {
            $_SESSION['carrito'][$clave]['cantidad'] = min(self::CANTIDAD_MAXIMA, $_SESSION['carrito'][$clave]['cantidad'] + $cantidad);
        } else {
            $_SESSION['carrito'][$clave] = [
                'id' => $producto['id'],
                'nombre' => $producto['nombre'],
                'imagen' => $producto['imagen'],
                'precio_unitario' => (float) $producto['precio'],
                'cantidad' => $cantidad,
                'extras' => [],
                'quitados' => [],
            ];
        }
    }

    private function redirigir($ruta)
    {
        header("Location: " . url . $ruta);
        exit();
    }
}
