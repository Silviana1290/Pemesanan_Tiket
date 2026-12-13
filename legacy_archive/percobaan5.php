<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dynamic Sidebar</title>
    <style>
        body {
            display: flex;
            font-family: Arial, sans-serif;
        }
        .sidebar {
            width: 200px;
            background: #f4f4f4;
            padding: 10px;
        }
        .content {
            flex-grow: 1;
            padding: 20px;
        }
        .link {
            display: block;
            padding: 10px;
            color: #333;
            text-decoration: none;
            cursor: pointer;
        }
        .link:hover {
            background: #ddd;
        }
    </style>
    <script>
        function loadContent(endpoint, text) {
            const xhr = new XMLHttpRequest();
            xhr.open('GET', endpoint, true);
            xhr.onload = function() {
                if (xhr.status === 200) {
                    document.getElementById('content-area').innerHTML = `<p>${text}</p>`;
                } else {
                    document.getElementById('content-area').innerHTML = 'Error loading content.';
                }
            };
            xhr.send();
        }
    </script>
</head>
<body>
    <div class="sidebar">
        <a class="link" onclick="loadContent('content/tag.php', 'Tag')">Tag</a>
        <a class="link" onclick="loadContent('content/category.php', 'Category')">Category</a>
        <a class="link" onclick="loadContent('content/settings.php', 'Settings')">Settings</a>
    </div>
    <div class="content" id="content-area">
        <h2>Welcome</h2>
        <p>Select an option from the sidebar to display content here.</p>
    </div>
</body>
</html>

<!-- File: content/tag.php -->
<?php
    echo 'Tag';
?>

<!-- File: content/category.php -->
<?php
    echo 'Category';
?>

<!-- File: content/settings.php -->
<?php
    echo 'Settings';
?>
