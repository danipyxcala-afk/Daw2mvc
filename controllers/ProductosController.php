<?php
//daos
include_once(__DIR__ . "/../dao/HamburguesasDAO.php");
include_once(__DIR__ . "/../dao/ComplementosDAO.php");
include_once(__DIR__ . "/../dao/BebidasDAO.php");
include_once(__DIR__ . "/../dao/PostresDAO.php");
include_once(__DIR__ . "/../dao/CategoriasDAO.php");
include_once(__DIR__ . "/../dao/IngredientesDAO.php");

//modelos
include_once(__DIR__ . "/../modelos/Hamburguesas.php");
include_once(__DIR__ . "/../modelos/Complementos.php");
include_once(__DIR__ . "/../modelos/Bebidas.php");
include_once(__DIR__ . "/../modelos/Postres.php");
include_once(__DIR__ . "/../modelos/Categorias.php");


class ProductosController
{
    private const CANTIDAD_MINIMA = 1;
    private const CANTIDAD_MAXIMA = 99;

    public function index()
    {
        if (!isset($_GET['pildora'])) {
            $_GET['pildora'] = "Todo";
        }
        $seleccionadas = $_GET['pildora'];

        //Clases individuales para filtros
        $categorias = CategoriasDAO::getAll();
        $categoriasActivas = $this->getCategoriasActivas();
        $coloresCategorias = $this->getColoresCat();
        $listadoProductos = $this->getListadoProductos();


        $listadoProductos = $this->quitarCategoriasInactivas($listadoProductos);

                $view = "views/productos/carta.php";
                include_once 'views/main.php';
    }

    public function carta()
    {
        $seleccionadas = $_GET['pildora'] ?? "Todo";
        $categorias = CategoriasDAO::getAll();
        $categoriasActivas = $this->getCategoriasActivas();
        $coloresCategorias = $this->getColoresCat();

        $listadoProductos = null;
        switch ($seleccionadas) {
            case 'Hamburguesas':
                $listadoProductos["hamburguesas"] = HamburguesasDAO::getAll();
                break;
            case 'Complementos':
                $listadoProductos["complementos"] = ComplementosDAO::getAll();
                break;
            case 'Bebidas':
                $listadoProductos["bebidas"] = BebidasDAO::getAll();
                break;
            case 'Postres':
                $listadoProductos["postres"] = PostresDAO::getAll();
                break;
            default:
                $listadoProductos["hamburguesas"] = HamburguesasDAO::getAll();
                $listadoProductos["complementos"] = ComplementosDAO::getAll();
                $listadoProductos["bebidas"] = BebidasDAO::getAll();
                $listadoProductos["postres"] = PostresDAO::getAll();
                break;
        }
        $listadoProductos = $this->quitarCategoriasInactivas($listadoProductos);

        $view = "views/productos/carta.php";
        include_once 'views/main.php';
    }

    public function detalle()
    {
        $producto = $this->getProductoActivo($_GET['id'] ?? 0);

        $ingredientes = $this->getIngredientesProducto($producto);
        $ingredientesBase = $ingredientes['base'];
        $extras = $ingredientes['extras'];

        $categoria = CategoriasDAO::getById($producto->getCategoriaId());
        $colorCategoria = $this->getColorCategoria($producto->getCategoriaId());

        $view = "views/productos/detalle.php";
        include_once 'views/main.php';
    }

    public function anadirCarrito()
    {

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . url . "index.php?controller=productos&action=carta");
            exit();
        }

        $id = (int) ($_POST['id'] ?? 0);
        // Limitar la cantidad entre CANTIDAD_MINIMA y CANTIDAD_MAXIMA
        $cantidad = max(self::CANTIDAD_MINIMA, min(self::CANTIDAD_MAXIMA, (int) ($_POST['cantidad'] ?? 1)));
        // productos en la hoja de detalle que se añaden (extras)
        $extras = $_POST['extras'] ?? [];
        // productos en la hoja de detalle que se quitan (ingredientes base que se quitan)
        $quitados = $_POST['quitados'] ?? [];
        $sumaExtras = 0;
        $extrasElegidos = [];
        $quitadosElegidos = [];
        $producto = $this->getProductoActivo($id);

        $ingredientesProducto = $this->getIngredientesProducto($producto);

        if (!empty($extras)) {

            // Sumar el precio de los extras seleccionados
            foreach ($ingredientesProducto['extras'] as $extra) {
                if (in_array($extra['id'], $extras)) {
                    $sumaExtras += (float) $extra['precio_extra'];
                    $extrasElegidos[] = $extra;
                }
            }
        }
        if (!empty($quitados)) {

            foreach ($ingredientesProducto['base'] as $base) {
                // los ingredientes fijos (la bebida) no se pueden quitar
                if (!$base['fija'] && in_array($base['id'], $quitados)) {
                    $quitadosElegidos[] = $base;
                }
            }

            // siempre tiene que quedar al menos un ingrediente base
            $totalBase = count($ingredientesProducto['base']);
            if ($totalBase > 0 && count($quitadosElegidos) === $totalBase) {
                array_pop($quitadosElegidos);
            }
        }
        // Calcular el precio total del producto con extras y cantidad
        $precioUnitario = (float) $producto->getPrecio() + $sumaExtras;

        if (!isset($_SESSION['carrito'])) {
            $_SESSION['carrito'] = [];
        }
        // Crear una clave única para el producto con extras y quitados
        $idsExtras = array_column($extrasElegidos, 'id');
        $idsQuitados = array_column($quitadosElegidos, 'id');
        sort($idsExtras);
        sort($idsQuitados);
        $clave = $id . '-e' . implode(',', $idsExtras) . '-q' . implode(',', $idsQuitados);
        // Si ya existe la misma combinación de producto + extras + quitados, sumar la cantidad sin pasar del maximo
        if (isset($_SESSION['carrito'][$clave])) {
            $_SESSION['carrito'][$clave]['cantidad'] = min(self::CANTIDAD_MAXIMA, $_SESSION['carrito'][$clave]['cantidad'] + $cantidad);
        } else {
            $_SESSION['carrito'][$clave] = [
                'id' => $id,
                'nombre' => $producto->getNombre(),
                'imagen' => $producto->getImagen(),
                'precio_unitario' => $precioUnitario,
                'cantidad' => $cantidad,
                'extras' => $extrasElegidos,
                'quitados' => $quitadosElegidos,
            ];
        }

        $_SESSION['aviso'] = "Producto añadido al carrito";
        header("Location: " . url . "index.php?controller=productos&action=carta&pildora=" . urlencode($_POST['pildora'] ?? "Todo"));
        exit;

    }

    // Busca el producto en cada categoría. Si no existe o no está activo, muestra el error 404
    private function getProductoActivo($id)
    {
        $id = (int) $id;
        $producto = HamburguesasDAO::getById($id)
            ?: ComplementosDAO::getById($id)
            ?: BebidasDAO::getById($id)
            ?: PostresDAO::getById($id);

        if (
            !$producto || !$producto->getActivo()
            || !CategoriasDAO::getById($producto->getCategoriaId())->getActiva()
        ) {
            showError(404, "No existe este producto");
        }
        return $producto;
    }
    private function quitarCategoriasInactivas($listado)
    {
        $resultado = [];
        foreach ($listado as $nombre => $productos) {
            // solo se queda el grupo si tiene productos y su categoría está activa
            if (count($productos) > 0 && CategoriasDAO::getById($productos[0]->getCategoriaId())->getActiva()) {
                $resultado[$nombre] = $productos;
            }
        }
        return $resultado;
    }

    // Separa los ingredientes en base (cantidad > 0) y extras (cantidad = 0)
    private function getIngredientesProducto($producto)
    {
        $resultado = ['base' => [], 'extras' => []];

        foreach (IngredientesDAO::getDetalleByProducto($producto->getId()) as $ingrediente) {
            if ((float) $ingrediente['cantidad'] > 0) {
                // Polimorfismo: cada producto decide qué ingredientes no se pueden quitar
                $ingrediente['fija'] = $producto->esIngredienteFijo($ingrediente);
                $resultado['base'][] = $ingrediente;
            } else {
                $resultado['extras'][] = $ingrediente;
            }
        }
        return $resultado;
    }

    // Mismo color que en la home y la carta: según la posición entre las categorías activas
    private function getColorCategoria($categoria_id)
    {
        $colores = $this->getColoresCat();
        $posicion = 0;
        foreach ($this->getCategoriasActivas() as $categoria) {
            if ($categoria->getId() == $categoria_id) {
                return $colores[$posicion % count($colores)];
            }
            $posicion++;
        }
        return null;
    }


    public function getCategoriasActivas()
    {
        return array_filter(CategoriasDAO::getAll(), function ($categoria) {
            return $categoria->getActiva();
        });
    }
    public function getColoresCat()
    {
        return ["oscuro", "medio", "claro", "gris"];

    }
    public function getListadoProductos()
    {

        $Hamburguesas = HamburguesasDAO::getAll();
        $Complementos = ComplementosDAO::getAll();
        $Bebidas = BebidasDAO::getAll();
        $Postres = PostresDAO::getAll();

        $listadoProductos["hamburguesas"] = $Hamburguesas;
        $listadoProductos["complementos"] = $Complementos;
        $listadoProductos["bebidas"] = $Bebidas;
        $listadoProductos["postres"] = $Postres;
        return $listadoProductos;
    }
}
