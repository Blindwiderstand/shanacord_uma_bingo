<section class="panel narrow">
    <h1>Admin sign-in</h1>
    <form method="post" action="/admin/login" class="stack">
        <?= csrf_field() ?>
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required autocomplete="current-password" autofocus>
        <button type="submit" class="button button-primary">Sign in</button>
    </form>
</section>
