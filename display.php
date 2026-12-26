<?php
/**
 * Standalone TV Display Queue Board
 * College Canteen Ordering & Management System
 */

require_once __DIR__ . '/includes/db_connect.php';

// Fetch the latest global broadcast announcement (if any)
$announcement = 'Welcome to the Canteen. Please show your token QR code to collect your order.';
try {
    $stmt = $pdo->query("SELECT title, message FROM notifications WHERE user_id IS NULL AND type IN ('broadcast', 'emergency') ORDER BY id DESC LIMIT 1");
    $res = $stmt->fetch();
    if ($res) {
        $announcement = $res['title'] . ": " . $res['message'];
    }
} catch (PDOException $e) {
    // Silent fail
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Canteen Live Display - Now Serving</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --bg-primary: #030712;
            --bg-card: #0b0f19;
            --primary: #FF9800;
            --success: #10b981;
            --warning: #f59e0b;
            --text-primary: #f9fafb;
            --text-secondary: #9ca3af;
        }
        body {
            background-color: var(--bg-primary);
            color: var(--text-primary);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow: hidden;
            height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .header-bar {
            background-color: var(--bg-card);
            border-bottom: 2px solid #1f2937;
            padding: 1.25rem 2rem;
        }
        .main-board {
            flex: 1;
            padding: 2rem;
            display: flex;
            gap: 2rem;
        }
        .board-col {
            flex: 1;
            background-color: var(--bg-card);
            border: 1px solid #1f2937;
            border-radius: 20px;
            padding: 2rem;
            display: flex;
            flex-direction: column;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        .board-title {
            font-size: 2.25rem;
            font-weight: 800;
            letter-spacing: 1px;
            border-bottom: 2px solid #1f2937;
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .serving-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            flex: 1;
            align-content: start;
        }
        .serving-card {
            background: linear-gradient(135deg, #064e3b 0%, #022c22 100%);
            border: 2px solid var(--success);
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            font-size: 4rem;
            font-weight: 900;
            color: #a7f3d0;
            box-shadow: 0 0 20px rgba(16,185,129,0.2);
            animation: pulse 2.5s infinite;
        }
        .next-list {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            flex: 1;
            align-content: start;
        }
        .next-card {
            background-color: #1e1b4b;
            border: 1px solid var(--primary);
            border-radius: 10px;
            padding: 1.25rem;
            text-align: center;
            font-size: 2.25rem;
            font-weight: 700;
            color: #c7d2fe;
        }
        .ticker-bar {
            background-color: #7f1d1d;
            color: white;
            padding: 0.75rem;
            font-size: 1.25rem;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            box-sizing: border-box;
            border-top: 2px solid #991b1b;
        }
        .ticker-text {
            display: inline-block;
            padding-left: 100%;
            animation: ticker 25s linear infinite;
        }
        @keyframes ticker {
            0% { transform: translate3d(0, 0, 0); }
            100% { transform: translate3d(-100%, 0, 0); }
        }
        @keyframes pulse {
            0% { transform: scale(1); box-shadow: 0 0 20px rgba(16,185,129,0.2); }
            50% { transform: scale(1.03); box-shadow: 0 0 35px rgba(16,185,129,0.4); }
            100% { transform: scale(1); box-shadow: 0 0 20px rgba(16,185,129,0.2); }
        }
        @media (max-width: 992px) {
            body {
                overflow-y: auto !important;
                height: auto !important;
            }
            .header-bar {
                flex-direction: column !important;
                gap: 1.5rem !important;
                padding: 1rem !important;
                text-align: center !important;
            }
            .header-bar .d-flex {
                flex-direction: column !important;
            }
            .main-board {
                flex-direction: column !important;
                padding: 1rem !important;
                gap: 1.5rem !important;
            }
            .board-col {
                padding: 1.5rem !important;
            }
            .serving-grid, .preparing-grid {
                grid-template-columns: 1fr !important;
                gap: 1rem !important;
            }
            .next-list {
                grid-template-columns: repeat(2, 1fr) !important;
            }
        }
    </style>
</head>
<body>

    <!-- Header bar -->
    <div class="header-bar d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            <i class="bi bi-cup-hot text-primary" style="font-size: 2.5rem;"></i>
            <div>
                <h2 class="mb-0 fw-bold">Live Counter Display</h2>
                <span class="text-secondary">Please check your token number here</span>
            </div>
        </div>
        
        <div class="d-flex gap-4 text-center">
            <div class="border-end pe-4">
                <span class="text-secondary small uppercase d-block">System Time</span>
                <h3 class="mb-0 fw-bold" id="clock-display">00:00:00</h3>
            </div>
            <div>
                <span class="text-secondary small uppercase d-block">Est. Waiting Time</span>
                <h3 class="mb-0 fw-bold text-warning" id="avg-wait-display">-- Min</h3>
            </div>
        </div>
    </div>

    <!-- Main board splits -->
    <div class="main-board">
        <!-- Now Serving (Ready) -->
        <div class="board-col">
            <div class="board-title text-success">
                <i class="bi bi-bell-fill"></i> NOW SERVING
            </div>
            <div class="serving-grid" id="serving-container">
                <div class="col-12 text-center text-secondary py-5">
                    <h3>Loading queue...</h3>
                </div>
            </div>
        </div>
        
        <!-- Preparing / Next up -->
        <div class="board-col">
            <div class="board-title text-primary">
                <i class="bi bi-clock-history"></i> NEXT IN LINE
            </div>
            <div class="next-list" id="next-container">
                <div class="col-12 text-center text-secondary py-5">
                    <h3>Loading queue...</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Scrolling Ticker Alert Banner -->
    <div class="ticker-bar">
        <div class="ticker-text" id="ticker-msg">
            <?php echo sanitize($announcement); ?>
        </div>
    </div>

    <!-- JavaScript dynamic updates -->
    <script>
        function updateClock() {
            const now = new Date();
            let hours = now.getHours();
            let minutes = now.getMinutes();
            let seconds = now.getSeconds();
            
            hours = hours < 10 ? '0' + hours : hours;
            minutes = minutes < 10 ? '0' + minutes : minutes;
            seconds = seconds < 10 ? '0' + seconds : seconds;
            
            document.getElementById('clock-display').innerText = hours + ':' + minutes + ':' + seconds;
        }
        setInterval(updateClock, 1000);
        updateClock();

        function fetchQueueBoard() {
            fetch('api/queue_update.php')
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    // Update avg wait
                    document.getElementById('avg-wait-display').innerText = data.avg_wait + ' Min';

                    // Update NOW SERVING
                    const servingContainer = document.getElementById('serving-container');
                    if (data.now_serving.length === 0) {
                        servingContainer.innerHTML = `
                            <div style="grid-column: span 2; text-align: center; padding-top: 4rem; color: var(--text-secondary);">
                                <h2>No orders ready</h2>
                                <p>Canteen staff is preparing fresh orders.</p>
                            </div>
                        `;
                    } else {
                        let servingHTML = '';
                        data.now_serving.forEach(tok => {
                            servingHTML += `<div class="serving-card">${tok}</div>`;
                        });
                        servingContainer.innerHTML = servingHTML;
                    }

                    // Update NEXT IN LINE
                    const nextContainer = document.getElementById('next-container');
                    if (data.next_in_line.length === 0) {
                        nextContainer.innerHTML = `
                            <div style="grid-column: span 3; text-align: center; padding-top: 4rem; color: var(--text-secondary);">
                                <h4>No pending orders</h4>
                            </div>
                        `;
                    } else {
                        let nextHTML = '';
                        data.next_in_line.forEach(tok => {
                            nextHTML += `<div class="next-card">${tok}</div>`;
                        });
                        nextContainer.innerHTML = nextHTML;
                    }
                }
            })
            .catch(err => console.error(err));
        }

        // Poll queue board every 3 seconds
        setInterval(fetchQueueBoard, 3000);
        fetchQueueBoard();
    </script>
</body>
</html>
