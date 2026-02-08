<?php
require_once 'config/db.php';

$settings = getSettings();
$salonName = $settings['salon_name'] ?? 'Smart Salon';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Queue Display - <?php echo $salonName; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        .queue-display {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
        }
        .pulse-animation {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        .blink {
            animation: blink 1s infinite;
        }
        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.3; }
        }
        .slide-in {
            animation: slideIn 0.5s ease-out;
        }
        @keyframes slideIn {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
    </style>
</head>
<body>
    <div class="queue-display min-h-screen text-white p-4 md:p-6">
        <!-- Header -->
        <div class="text-center mb-4 md:mb-6">
            <h1 class="text-2xl md:text-4xl font-bold mb-1">
                <i class="fas fa-cut mr-2"></i><?php echo $salonName; ?>
            </h1>
            <?php if ($settings['address']): ?>
            <p class="text-sm md:text-base text-gray-400"><?php echo $settings['address']; ?></p>
            <?php endif; ?>
        </div>
        
        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-6 max-w-7xl mx-auto">
            <!-- Now Serving -->
            <div class="bg-gradient-to-br from-green-500 to-emerald-600 rounded-xl md:rounded-2xl p-4 md:p-6 shadow-2xl">
                <h2 class="text-lg md:text-xl font-bold mb-4 flex items-center">
                    <i class="fas fa-bell mr-2 pulse-animation"></i>NOW SERVING
                </h2>
                <div id="nowServing" class="space-y-3">
                    <p class="text-white/60 text-sm">Loading...</p>
                </div>
            </div>
            
            <!-- Next in Queue -->
            <div class="bg-gradient-to-br from-amber-500 to-orange-600 rounded-xl md:rounded-2xl p-4 md:p-6 shadow-2xl">
                <h2 class="text-lg md:text-xl font-bold mb-4 flex items-center">
                    <i class="fas fa-users mr-2"></i>NEXT IN QUEUE
                </h2>
                <div id="nextQueue" class="space-y-2">
                    <p class="text-white/60 text-sm">Loading...</p>
                </div>
            </div>
            
            <!-- Barbers Status -->
            <div class="md:col-span-2 lg:col-span-1 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl md:rounded-2xl p-4 md:p-6 shadow-2xl">
                <h2 class="text-lg md:text-xl font-bold mb-4 flex items-center">
                    <i class="fas fa-user-tie mr-2"></i>BARBER STATUS
                </h2>
                <div id="chairsDisplay" class="grid grid-cols-2 md:grid-cols-3 gap-2 md:gap-3">
                    <p class="text-white/60 text-sm">Loading...</p>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="text-center mt-4 md:mt-6 text-gray-400 text-xs md:text-sm">
            <p>Auto-refreshing every 5 seconds | <span id="currentTime"></span></p>
            <?php if ($settings['phone']): ?>
            <p class="mt-1"><i class="fas fa-phone mr-1"></i><?php echo $settings['phone']; ?></p>
            <?php endif; ?>
            <a href="index.php" class="text-purple-300 hover:text-white mt-2 inline-block">
                <i class="fas fa-calendar-plus mr-1"></i> Book Appointment Online
            </a>
        </div>
    </div>

    <script>
        function updateDisplay() {
            fetch('api/queue_status.php')
                .then(response => response.json())
                .then(data => {
                    // Now Serving
                    if (data.serving.length > 0) {
                        document.getElementById('nowServing').innerHTML = data.serving.map(b => `
                            <div class="bg-white/20 rounded-lg p-3 slide-in">
                                <div class="flex items-center justify-between">
                                    <p class="text-3xl md:text-4xl font-bold blink">${b.ticket_no}</p>
                                    <div class="text-right">
                                        <p class="text-sm font-medium">Chair ${b.chair_number}</p>
                                        <p class="text-xs opacity-80">${b.barber_name}</p>
                                    </div>
                                </div>
                                <p class="text-xs md:text-sm opacity-80 mt-1">${b.customer_name} - ${b.service_name}</p>
                                <p class="text-xs opacity-60">~${b.remaining_min} min remaining</p>
                            </div>
                        `).join('');
                    } else {
                        document.getElementById('nowServing').innerHTML = '<p class="text-white/60 text-sm py-4">No one being served</p>';
                    }
                    
                    // Next Queue - Group by barber preference
                    if (data.waiting.length > 0) {
                        document.getElementById('nextQueue').innerHTML = data.waiting.slice(0, 6).map((b, i) => `
                            <div class="bg-white/20 rounded-lg p-2 md:p-3 flex justify-between items-center ${i === 0 ? 'border-2 border-white/50 bg-white/30' : ''}">
                                <div class="flex items-center">
                                    <span class="text-xl md:text-2xl font-bold mr-3">${b.ticket_no}</span>
                                    ${b.preferred_barber ? `<span class="text-xs bg-white/20 px-2 py-1 rounded"><i class="fas fa-user-tie mr-1"></i>${b.preferred_barber}</span>` : '<span class="text-xs opacity-60">Any</span>'}
                                </div>
                                <div class="text-right">
                                    <span class="text-xs">${b.service_name}</span>
                                    <p class="text-xs opacity-60">${b.estimated_time}</p>
                                </div>
                            </div>
                        `).join('');
                    } else {
                        document.getElementById('nextQueue').innerHTML = '<p class="text-white/60 text-sm py-4">Queue is empty</p>';
                    }
                    
                    // Barbers/Chairs
                    document.getElementById('chairsDisplay').innerHTML = data.chairs.map(c => `
                        <div class="rounded-lg p-3 text-center ${c.status === 'free' ? 'bg-green-500/40' : 'bg-red-500/40'}">
                            <i class="fas fa-user-tie text-xl md:text-2xl mb-1"></i>
                            <p class="font-bold text-sm">${c.barber_name}</p>
                            <p class="text-xs opacity-80">Chair ${c.chair_number}</p>
                            <p class="text-xs font-medium ${c.status === 'free' ? 'text-green-300' : 'text-red-300'}">${c.status === 'free' ? 'AVAILABLE' : 'BUSY'}</p>
                            ${c.current_ticket ? `<p class="text-xs mt-1 bg-white/20 rounded px-1">#${c.current_ticket}</p>` : ''}
                            ${c.waiting_count > 0 ? `<p class="text-xs text-amber-300">${c.waiting_count} waiting</p>` : ''}
                        </div>
                    `).join('');
                })
                .catch(err => console.error('Error:', err));
            
            document.getElementById('currentTime').textContent = new Date().toLocaleTimeString('en-US', {
                hour: 'numeric',
                minute: '2-digit',
                second: '2-digit',
                hour12: true
            });
        }
        
        updateDisplay();
        setInterval(updateDisplay, 5000);
    </script>
</body>
</html>
