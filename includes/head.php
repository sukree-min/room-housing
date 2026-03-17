<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HR | แดชบอร์ด</title>
    <link href="/kch-housing/assets/img/favicon.png" rel="icon">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=K2D:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css"/>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <link rel="stylesheet" href="https://cdn.datatables.net/2.0.0/css/dataTables.tailwindcss.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/3.0.0/css/responsive.dataTables.min.css">

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>

    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script src="/OK/kchb-all/assets/js/fullcalendar/index.global.js"></script>

    <script src="https://cdn.datatables.net/2.0.0/js/dataTables.js"></script>
    <script src="https://cdn.datatables.net/2.0.0/js/dataTables.tailwindcss.js"></script>
    <script src="https://cdn.datatables.net/responsive/3.0.0/js/dataTables.responsive.js"></script>
    <script src="https://cdn.datatables.net/responsive/3.0.0/js/responsive.tailwindcss.js"></script>

    <script src="/kch-housing/assets/js/main.js"></script>


    
    
    <!-- <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script> -->
    <!-- <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script> -->
    <!-- <script src="https://cdn.datatables.net/responsive/2.4.1/js/dataTables.responsive.min.js"></script> -->


    <style>
        /* Import Sarabun Font (Recommended for Thai web apps) */
        @import url('https://fonts.googleapis.com/css2?family=Sarabun:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap');
        
        /* Base styles */
        body {
            font-family: 'Sarabun', sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        /* --- Menu Card Styles (คงไว้ตามเดิม) --- */
        .menu-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            
            padding: 1.5rem; 
            background-color: white;
            border-radius: 1rem; 
            box-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1); 
            transition: all 0.3s ease-in-out;
            border: 1px solid #e5e7eb; 
            text-decoration: none;
            position: relative;
            overflow: hidden; 
        }

        .menu-card:hover {
            transform: translateY(-7px); 
            box-shadow: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1); 
            border-color: var(--card-color, #d1d5db); 
        }
        
        .menu-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: var(--card-color, #f3f4f6);
            opacity: 0;
            transition: opacity 0.3s ease-in-out;
            pointer-events: none;
            z-index: 0;
        }

        .menu-card:hover::before {
            opacity: 0.05; 
        }

        .menu-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 4.5rem; 
            width: 4.5rem; 
            margin-bottom: 1rem; 
            border-radius: 9999px; 
            transition: transform 0.3s ease-in-out, box-shadow 0.3s ease-in-out;
            z-index: 1; 
        }
        
        .menu-card:hover .menu-icon {
            transform: scale(1.05); 
            box-shadow: 0 0 0 4px rgba(255, 255, 255, 0.7); 
        }

        .menu-title {
            font-size: 1.125rem; 
            font-weight: 600; 
            color: #1f2937; 
            text-align: center;
            margin-bottom: 0.25rem;
            z-index: 1;
        }
        
        .menu-code {
            font-size: 0.875rem; 
            color: #6b7280; 
            font-weight: 500;
            z-index: 1;
        }
    </style>