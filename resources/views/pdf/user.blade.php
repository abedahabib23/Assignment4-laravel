<!DOCTYPE html>
<html>
<head>
    <title>User PDF</title>
    <style>
        body { font-family: sans-serif; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 5px; }
    </style>
</head>
<body>
    <h1>User Info</h1>
    <p>Name: {{ $userData->name }}</p>
    <p>Email: {{ $userData->email }}</p>

    <h2>Notes</h2>
    <table>
        <thead>
            <tr>
                <th>Title</th>
                <th>Content</th>
            </tr>
        </thead>
        {{-- <tbody>
            @foreach($userData->notes as $note)
                <tr>
                    <td>{{ $note->title }}</td>
                    <td>{{ $note->content }}</td>
                </tr>
            @endforeach
        </tbody> --}}
    </table>
</body>
</html>
