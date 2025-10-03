

<!DOCTYPE html>
<html>
<head>
    <title>Register</title>
</head>
<body>
    <h1>Register (JWT)</h1>
    <form id="registerForm">
        <input type="text" id="name" placeholder="Name" required>
        <input type="email" id="email" placeholder="Email" required>
        <input type="password" id="password" placeholder="Password" required>
        <input type="password" id="password_confirmation" placeholder="Confirm Password" required>
        <button type="submit">Register</button>
    </form>

    <p id="message"></p>

    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script>
    document.getElementById('registerForm').addEventListener('submit', async function(e) {
        e.preventDefault();

        try {
            let response = await axios.post("{{ url('/api/auth/register') }}", {
                name: document.getElementById('name').value,
                email: document.getElementById('email').value,
                password: document.getElementById('password').value,
                password_confirmation: document.getElementById('password_confirmation').value
            });

            let data = response.data;
            localStorage.setItem('token', data.data.access_token);

            document.getElementById('message').innerText = "Registration successful ✅";
            console.log("Token:", data.data.access_token);
        } catch (error) {
            document.getElementById('message').innerText = "Register failed ❌";
            console.error(error.response.data);
        }
    });
    </script>
</body>
</html>
