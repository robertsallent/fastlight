<!DOCTYPE html>
<html lang="<?= e(LANGUAGE_CODE) ?>">
	<head>
		<meta charset="<?= e(HTML_CHARSET) ?>">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<meta name="referrer" content="no-referrer">
		<meta name="robots" content="noindex, nofollow">
		<title>Nueva contraseña en <?= e(APP_NAME) ?></title>
		<?= $template->css() ?>
	</head>

	<body>
		<?= $template->login() ?>
		<?= $template->menu() ?>
		<?= $template->header(null, 'Recuperación de contraseña') ?>
		<?= $template->breadCrumbs([
			"LogIn" => "/Login",
			"Recuperar contraseña" => "/forgot-password",
			"Nueva contraseña" => null
		]) ?>
		<?= $template->messages() ?>
		<?= $template->acceptCookies() ?>

		<main>
			<form class="w50 phone100 centered-block my2" method="POST" id="login" action="/forgot-password/update">
				<?= csrf() ?>
				<input type="hidden" name="token" value="<?= e($token, true) ?>">

				<h2 class="centered">Elige una nueva contraseña</h2>

				<div class="m1">
					<label class="mandatory" for="password">Nueva contraseña</label>
					<div class="password-wrapper long">
						<input class="long" type="password" name="password" id="password" autocomplete="new-password" required>
						<button class="button" type="button" aria-controls="password" aria-pressed="false" aria-label="Mostrar nueva contraseña">
							<img src="/images/icons/view.png" alt="">
						</button>
					</div>
					<br>
					<label class="mandatory" for="password-confirmation">Confirma la contraseña</label>
					<div class="password-wrapper long">
						<input class="long" type="password" name="password_confirmation" id="password-confirmation" autocomplete="new-password" required>
						<button class="button" type="button" aria-controls="password-confirmation" aria-pressed="false" aria-label="Mostrar confirmación de contraseña">
							<img src="/images/icons/view.png" alt="">
						</button>
					</div>
				</div>

				<div class="centered my3">
					<input type="submit" class="button phone75" value="Guardar contraseña">
				</div>
			</form>
		</main>

		<?= $template->footer() ?>
		<?= $template->version() ?>

		<script>
			document.querySelectorAll('#login .password-wrapper button').forEach(button => {
				const input = document.getElementById(button.getAttribute('aria-controls'));

				button.addEventListener('click', () => {
					const show = input.type === 'password';
					input.type = show ? 'text' : 'password';
					button.setAttribute('aria-pressed', String(show));
				});
			});
		</script>
	</body>
</html>
