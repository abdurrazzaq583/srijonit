<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="refresh" content="0; url={{ config('app.url') }}/user-login">
    <title>{{ $settings['title'] ?? 'Login' }}</title>
</head>
<body>
    <script type="text/javascript">
        window.location.href = "{{ config('app.url') }}/user-login";
    </script>
</body>
</html>
