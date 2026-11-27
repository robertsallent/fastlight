<main>

    <h1>Test de autenticación</h1>

    <section>
    
    	<h2>User::authenticate()</h2>
    	
        <p>El método <code>User::authenticate()</code> sirve para autenticar usuarios y darles 
        acceso a la aplicación o a distintos recursos. Es usado desde el mecanismo de <i>Login</i> 
        de <i>FastLight</i>.</p>
        
        <p>Recibe por parámetro email/teléfono y la contraseña tal como se introdujo y retorna el usuario
        que tiene esos datos o <i>NULL</i> si no existe.</p>
     
     </section>
     
     
     <section id="email">   
        <h3>Autenticación por email</h3>
        
        <p>Ejemplo de identificación <b>correcta</b> del usuario <i>test@fastlight.org</i>:<br> 
        <code>User::authenticate('test@fastlight.org', '1234')</code>.</p>
    
        <?php dump(User::authenticate('test@fastlight.org', '1234') !== null); ?>    
        
        
        <p>Ejemplo de identificación <b>incorrecta</b> del usuario <i>test@fastlight.org</i> (password incorrecto):<br> 
        <code>User::authenticate('test@fastlight.org', '5678')</code>.</p>
    
        <?php dump(User::authenticate('test@fastlight.org', '5678') !== null); ?>  
        
        
        <p>Ejemplo de identificación <b>incorrecta</b> del usuario <i>noexiste@example.test</i> (no existe): <br>
        <code>User::authenticate('noexiste@example.test', '1234')</code>.</p>  
        
        <?php dump(User::authenticate('noexiste@example.test', '1234') !== null); ?>

     </section>   
     
     
     <section id="phone">   
        <h3>Autenticación por teléfono</h3>
         
        
        <p>Identificación <b>correcta</b> del usuario mediante el teléfono 000004:<br>
        <code>User::authenticate('000004', '1234')</code>.</p>  
        
        <?php dump(User::authenticate('000004', '1234') !== null); ?>
        
         
        <p>Identificación <b>incorrecta</b> del usuario mediante el teléfono 000004 (password incorrecto):<br>
        <code>User::authenticate('000004', '5678')</code>.</p> 
        
        <?php dump(User::authenticate('000004', '5678') !== null); ?>
        
        
        <p>Identificación <b>incorrecta</b> del usuario mediante el teléfono 999999 (no existe):<br>
        <code>User::authenticate('999999', '1234')</code>.</p>  
        
        <?php dump(User::authenticate('999999', '1234') !== null); ?> 
	</section>
</main>
        

    
    
