<!DOCTYPE html>
<html lang="en">
<head>
    @include('layouts.header')
</head>
<body>

    Selamat Datang {{ $nama ?? 'Guest' }} 
    <hr>

    @yield('konten')

    <hr>

    @include('layouts.footer')

</body>
</html>