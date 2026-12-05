<div class="grid gap-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Selamat datang, {{ auth()->user()->name }}</h1>
        <p class="text-muted-foreground">Anda masuk sebagai {{ auth()->user()->role->label() }}.</p>
    </div>
</div>
