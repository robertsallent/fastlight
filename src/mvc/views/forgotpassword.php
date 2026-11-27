<!DOCTYPE html>
<html lang="<?= LANGUAGE_CODE ?>">
	<head>
		<?= $template->metaData(
                "Recuperar contraseña",
                "Solicitud de un enlace para restablecer la contraseña"
        ) ?>           
        <?= $template->css() ?>
	</head>
	
	<body>
		<?= $template->login() ?>
		<?= $template->menu() ?>
		<?= $template->header(null, 'Recuperación de contraseña') ?>
		<?= $template->breadCrumbs(["LogIn" => "/Login", "Recuperar contraseña" => null]) ?>
		<?= $template->messages() ?>
		<?= $template->acceptCookies() ?>
		
		<main>
			
        		<form class="w50 phone100 centered-block my2" method="POST" id="login" action="/forgot-password/send">
        			
        			<?= csrf() ?>
        			
        			<h2 class="centered">Solicitar enlace</h2>
    				<p class="info">Si el correo electrónico y el teléfono coinciden con una cuenta,
    					recibirás un enlace para elegir una nueva contraseña.</p>
    				
    				<div class="m1">
            			<label for="email">Correo electrónico</label>
            			<input class="long" type="email" name="email" id="email" autocomplete="email" value="<?= e(old('email')) ?>" required>
            			<br>
            			<label for="phone">Teléfono</label>
            			<input class="long" type="tel" name="phone" id="phone" autocomplete="tel" value="<?= e(old('phone')) ?>" required>
        			</div>
        			
        			
        			<div class="centered my3">
        				<input type="submit" class="button phone75" name="nueva" value="Enviar enlace">
        			</div>  
        			
        			<div class="right phone-centered">
        				<a class="button-light phone75" href="/Login">Volver al acceso</a>
        			</div>      			
        		</form>
        		
        		
    		
		</main>
		
		<?= $template->footer() ?>
		<?= $template->version() ?>
	</body>
</html>

