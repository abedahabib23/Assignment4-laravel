

<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
</head>
<body>
    <h1>Login (JWT)</h1>
    <form id="loginForm">
        <input type="email" id="email" placeholder="Email" required>
        <input type="password" id="password" placeholder="Password" required>
        <button type="submit">Login</button>
    </form>

    <p id="message"></p>

    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script>
    document.getElementById('loginForm').addEventListener('submit', async function(e) {
        e.preventDefault();

        let email = document.getElementById('email').value;
        let password = document.getElementById('password').value;

        try {
            let response = await axios.post("{{ url('/api/auth/login') }}", {
                email: email,
                password: password
            });

            let data = response.data;
            // خزن التوكن بالـ localStorage
            localStorage.setItem('token', data.data.access_token);

            document.getElementById('message').innerText = "Login successful ✅";
            console.log("Token:", data.data.access_token);
        } catch (error) {
            document.getElementById('message').innerText = "Login failed ❌";
            console.error(error.response.data);
        }
    });
    </script>
</body>
</html>
