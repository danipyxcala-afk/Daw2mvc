<div class="container">
    <nav>
        <ol class="breadcrumb small mb-4">
            <li class="breadcrumb-item"><a href="<?= url ?>index.php?controller=home">Inicio</a></li>
            <li class="breadcrumb-item active fw-bold">Ofertas</li>
        </ol>
    </nav>

    <h1>Ofertas</h1>
    <p class="mb-4">Aprovecha nuestras promociones antes de que acaben. Se aplican solas en el carrito.</p>

    <?php if (count($ofertas) === 0) { ?>
        <p>Ahora mismo no hay ofertas. ¡Vuelve pronto!</p>
    <?php } ?>

    <div class="row g-4 mb-5">
        <?php foreach ($ofertas as $oferta) {
            $productos = $productosOferta[$oferta->getId()];
            //lo que costarian los productos sueltos (para tachar el precio del combo)
            $precioSuelto = array_sum(array_column($productos, 'precio'));
            ?>
            <!-- el combo ocupa todo el ancho, las demas la mitad; la clase oferta--tipo le da su diseño -->
            <div class="<?= $oferta->getTipo() === 'combo' ? 'col-12' : 'col-12 col-md-6' ?>">
                <article class="oferta oferta--<?= texto($oferta->getTipo()) ?> h-100 d-flex flex-column gap-3 p-4 p-md-5 rounded-4">

                    <?php if ($oferta->getTipo() === 'combo') { ?>
                        <!-- COMBO: texto a un lado y las fotos de sus productos en fila al otro -->
                        <div class="d-flex flex-column flex-lg-row gap-4 align-items-lg-center">
                            <div class="flex-grow-1">
                                <p class="oferta__tipo m-0">Menú</p>
                                <h2 class="fs-1 my-2"><?= texto($oferta->getNombre()) ?></h2>
                                <p><?= dato($oferta->getDescripcion()) ?></p>
                                <p class="fs-2 fw-bold m-0">
                                    <?php if ($precioSuelto > $oferta->getValor()) { ?>
                                        <s class="oferta__tachado fs-5 fw-normal"><?= precio($precioSuelto) ?></s>
                                    <?php } ?>
                                    <?= precio($oferta->getValor()) ?>
                                </p>
                            </div>
                            <div class="d-flex gap-3">
                                <?php foreach ($productos as $producto) { ?>
                                    <img class="oferta__foto rounded-4 object-fit-contain" src="<?= url . "assets/" . texto($producto['imagen']) ?>"
                                        alt="<?= texto($producto['nombre']) ?>" width="140" height="140" loading="lazy">
                                <?php } ?>
                            </div>
                        </div>
                        <form method="POST" action="<?= url ?>index.php?controller=ofertas&action=anadir">
                            <input type="hidden" name="oferta_id" value="<?= (int) $oferta->getId() ?>">
                            <button type="submit" class="boton boton--primario">Añadir el menú al carrito</button>
                        </form>

                    <?php } elseif ($oferta->getTipo() === '2x1') { ?>
                        <!-- 2x1: etiqueta enorme y un boton por cada producto que entra -->
                        <p class="oferta__etiqueta m-0">2x1</p>
                        <h2 class="fs-3 m-0"><?= texto($oferta->getNombre()) ?></h2>
                        <p class="m-0"><?= dato($oferta->getDescripcion()) ?></p>
                        <div class="d-flex flex-wrap gap-3 mt-auto">
                            <?php foreach ($productos as $producto) { ?>
                                <form class="oferta__producto d-flex flex-column align-items-center gap-2 p-3 rounded-4" method="POST"
                                    action="<?= url ?>index.php?controller=ofertas&action=anadir">
                                    <img class="oferta__foto object-fit-contain" src="<?= url . "assets/" . texto($producto['imagen']) ?>"
                                        alt="<?= texto($producto['nombre']) ?>" width="120" height="120" loading="lazy">
                                    <input type="hidden" name="oferta_id" value="<?= (int) $oferta->getId() ?>">
                                    <input type="hidden" name="producto_id" value="<?= (int) $producto['id'] ?>">
                                    <button type="submit" class="boton boton--primario boton--sm">2 <?= texto($producto['nombre']) ?></button>
                                </form>
                            <?php } ?>
                        </div>

                    <?php } elseif ($oferta->getTipo() === 'descuento') { ?>
                        <!-- DESCUENTO: porcentaje enorme y miniaturas redondas de los productos -->
                        <p class="oferta__etiqueta m-0">−<?= (float) $oferta->getValor() ?>%</p>
                        <h2 class="fs-3 m-0"><?= texto($oferta->getNombre()) ?></h2>
                        <p class="m-0"><?= dato($oferta->getDescripcion()) ?></p>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($productos as $producto) { ?>
                                <img class="oferta__miniatura rounded-circle object-fit-contain" src="<?= url . "assets/" . texto($producto['imagen']) ?>"
                                    alt="<?= texto($producto['nombre']) ?>" title="<?= texto($producto['nombre']) ?>" width="64" height="64" loading="lazy">
                            <?php } ?>
                        </div>
                        <a href="<?= url ?>index.php?controller=productos" class="boton boton--borde boton--sm align-self-start mt-auto">Ver la carta</a>

                    <?php } else { ?>
                        <!-- CODIGO: parece un cupon recortable, con el codigo para escribirlo en el carrito -->
                        <h2 class="fs-3 m-0"><?= texto($oferta->getNombre()) ?></h2>
                        <p class="m-0"><?= dato($oferta->getDescripcion()) ?></p>
                        <p class="oferta__codigo align-self-start m-0 px-4 py-2 rounded-3"><?= texto($oferta->getCodigo()) ?></p>
                        <p class="small m-0 mt-auto">Escríbelo en el carrito, en «Código promocional».</p>
                    <?php } ?>

                    <!-- hasta cuando dura (si no tiene fecha de fin no se pone) -->
                    <?php if ($oferta->getFechaFin() !== null) { ?>
                        <p class="small m-0">Hasta el <?= fecha($oferta->getFechaFin()) ?></p>
                    <?php } ?>
                </article>
            </div>
        <?php } ?>
    </div>
</div>
