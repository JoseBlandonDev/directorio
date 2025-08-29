<?php
/**
 * Página de planes de publicación para negocios
 * Muestra los 3 planes y botones de solicitud
 */
include 'header.php';
?>
<main>
    <section class="planes-publicacion">
        <h1>Planes para publicar tu negocio</h1>
        <div class="tabla-planes">
            <!-- Plan Básico -->
            <div class="plan basico">
                <h2>Básico</h2>
                <p class="precio">$50.000 COP</p>
                <ul>
                    <li>1 foto del negocio</li>
                    <li>Sin reseñas de clientes</li>
                    <li>Sin ubicación en el mapa</li>
                    <li>Aparece en el buscador</li>
                </ul>
                <form action="solicitud_plan.php" method="get">
                    <button type="submit" name="plan" value="basico">Solicitar información</button>
                </form>
            </div>
            <!-- Plan Estándar -->
            <div class="plan estandar">
                <h2>Estándar</h2>
                <p class="precio">$100.000 COP</p>
                <ul>
                    <li>Hasta 3 fotos del negocio</li>
                    <li>Reseñas de clientes</li>
                    <li>Mapa de ubicación</li>
                    <li>Aparece en el buscador</li>
                </ul>
                <form action="solicitud_plan.php" method="get">
                    <button type="submit" name="plan" value="estandar">Solicitar información</button>
                </form>
            </div>
            <!-- Plan Premium (recomendado) -->
            <div class="plan premium" style="z-index:2;">
                <div class="plan-recomendado">RECOMENDADO</div>
                <h2>Premium</h2>
                <p class="precio">$150.000 COP</p>
                <ul>
                    <li>Perfil destacado en el carrusel</li>
                    <li>Perfil completo</li>
                    <li>Cupones o promociones</li>
                </ul>
                <form action="solicitud_plan.php" method="get">
                    <button type="submit" name="plan" value="premium">Solicitar información</button>
                </form>
            </div>
        </div>
    </section>
</main>
<?php include 'footer.php'; ?> 