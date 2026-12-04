<!DOCTYPE html>
<html lang="en" class="h-full bg-black">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anchor Restricted | Access Denied</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Tailwind CSS Play CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        gold: {
                            400: '#FAD05A',
                            500: '#F5C542',
                            600: '#D5A72B'
                        },
                        charcoal: {
                            900: '#0E0E10',
                            800: '#141416',
                            700: '#1A1A1E'
                        }
                    },
                    fontFamily: {
                        heading: ['Bebas Neue', 'sans-serif'],
                        body: ['Outfit', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background: radial-gradient(circle at center, #181109 0%, #000000 100%);
        }
    </style>
</head>
<body class="h-full flex items-center justify-center p-4">
    <div class="w-full max-w-md text-center space-y-6">
        <!-- Icon -->
        <div class="inline-flex p-4 bg-red-500/10 border border-red-500/20 rounded-full text-red-500 text-5xl mb-2 animate-bounce">
            <i class="fa-solid fa-skull-crossbones"></i>
        </div>
        
        <!-- Header -->
        <div>
            <h1 class="text-4xl font-heading text-white tracking-widest">DECK RESTRICTED</h1>
            <p class="text-xs text-red-400 font-semibold uppercase tracking-wider mt-1">403 Forbidden Error</p>
        </div>

        <!-- Copy -->
        <p class="text-sm text-gray-400 leading-relaxed max-w-sm mx-auto">
            You do not possess the clearance ranks required to board this command deck. Your attempt has been logged in the audit trail.
        </p>

        <!-- Action Button -->
        <div class="pt-4">
            <a href="index.php"
                class="inline-flex items-center gap-2 bg-gradient-to-r from-gold-600 to-gold-500 hover:from-gold-500 hover:to-gold-400 text-black font-bold py-3 px-6 rounded-xl shadow-md transition-all duration-200">
                <i class="fa-solid fa-house"></i>
                <span>RETURN TO CONTROL ROOM</span>
            </a>
        </div>
    </div>
</body>
</html>
