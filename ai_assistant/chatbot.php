<?php 
session_start();
require_once '../config/db.php'; 

// Get some real data for smarter responses
try {
    $available_cars = $pdo->query("SELECT COUNT(*) FROM cars WHERE status = 'available'")->fetchColumn();
    $min_price = $pdo->query("SELECT MIN(price_per_day) FROM cars WHERE status = 'available'")->fetchColumn() ?? 0;
    $max_price = $pdo->query("SELECT MAX(price_per_day) FROM cars WHERE status = 'available'")->fetchColumn() ?? 0;
    $popular_cars = $pdo->query("SELECT make, model FROM cars WHERE status = 'available' LIMIT 5")->fetchAll();
} catch(PDOException $e) {
    $available_cars = 0;
    $min_price = 0;
    $max_price = 0;
    $popular_cars = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Assistant - Car Rental System</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        * {
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px 0;
        }
        
        /* Navbar */
        .navbar {
            background: rgba(0, 0, 0, 0.3) !important;
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }
        
        .nav-link {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .nav-link:hover {
            color: white !important;
        }
        
        .nav-link.active {
            color: #ffc107 !important;
        }
        
        /* Chat Container */
        .chat-wrapper {
            max-width: 900px;
            margin: 0 auto;
        }
        
        .chat-card {
            border: none;
            border-radius: 25px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: slideUp 0.6s ease;
            background: white;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 25px 30px;
            text-align: center;
        }
        
        .card-header .bot-avatar {
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 2.5rem;
            color: white;
        }
        
        .card-header h4 {
            color: white;
            font-weight: 600;
            margin: 0;
            font-size: 1.6rem;
        }
        
        .card-header .subtitle {
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.9rem;
            margin-top: 5px;
        }
        
        .card-header .status {
            display: inline-flex;
            align-items: center;
            background: rgba(40, 167, 69, 0.3);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            margin-top: 10px;
            color: white;
        }
        
        .card-header .status .dot {
            width: 8px;
            height: 8px;
            background: #28a745;
            border-radius: 50%;
            margin-right: 8px;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: 0.5;
            }
        }
        
        .card-body {
            padding: 0;
            background: #f8f9fa;
        }
        
        /* Chat Messages */
        .chat-container {
            height: 500px;
            overflow-y: auto;
            padding: 25px;
            background: #f8f9fa;
            scroll-behavior: smooth;
        }
        
        .chat-container::-webkit-scrollbar {
            width: 8px;
        }
        
        .chat-container::-webkit-scrollbar-track {
            background: #e1e1e1;
            border-radius: 10px;
        }
        
        .chat-container::-webkit-scrollbar-thumb {
            background: #667eea;
            border-radius: 10px;
        }
        
        .chat-message {
            display: flex;
            margin-bottom: 20px;
            animation: messageSlide 0.3s ease;
        }
        
        @keyframes messageSlide {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .chat-message.user {
            justify-content: flex-end;
        }
        
        .chat-message.bot {
            justify-content: flex-start;
        }
        
        .message-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            margin: 0 10px;
            flex-shrink: 0;
        }
        
        .user .message-avatar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            order: 2;
        }
        
        .bot .message-avatar {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            order: 0;
        }
        
        .message-content {
            max-width: 70%;
            padding: 15px 20px;
            border-radius: 20px;
            position: relative;
            line-height: 1.6;
        }
        
        .user .message-content {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-bottom-right-radius: 5px;
            order: 1;
        }
        
        .bot .message-content {
            background: white;
            color: #333;
            border-bottom-left-radius: 5px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            order: 1;
        }
        
        .message-time {
            font-size: 0.75rem;
            opacity: 0.7;
            margin-top: 5px;
            text-align: right;
        }
        
        /* Typing Indicator */
        .typing-indicator {
            display: none;
            padding: 15px 20px;
            background: white;
            border-radius: 20px;
            border-bottom-left-radius: 5px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            max-width: 100px;
            margin-left: 55px;
            margin-bottom: 20px;
        }
        
        .typing-indicator.show {
            display: inline-block;
            animation: messageSlide 0.3s ease;
        }
        
        .typing-indicator span {
            display: inline-block;
            width: 8px;
            height: 8px;
            background: #667eea;
            border-radius: 50%;
            margin: 0 2px;
            animation: typing 1.4s infinite;
        }
        
        .typing-indicator span:nth-child(2) {
            animation-delay: 0.2s;
        }
        
        .typing-indicator span:nth-child(3) {
            animation-delay: 0.4s;
        }
        
        @keyframes typing {
            0%, 60%, 100% {
                transform: translateY(0);
                opacity: 0.7;
            }
            30% {
                transform: translateY(-10px);
                opacity: 1;
            }
        }
        
        /* Quick Suggestions */
        .quick-suggestions {
            padding: 15px 25px;
            background: white;
            border-top: 1px solid #e1e1e1;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .suggestion-chip {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border: 2px solid #e1e1e1;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            color: #666;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .suggestion-chip:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-color: #667eea;
            transform: translateY(-2px);
        }
        
        .suggestion-chip i {
            margin-right: 5px;
        }
        
        /* Input Area */
        .input-area {
            padding: 20px 25px;
            background: white;
            border-top: 1px solid #e1e1e1;
        }
        
        .input-group {
            border-radius: 25px;
            overflow: hidden;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
        }
        
        .input-group .form-control {
            border: none;
            padding: 15px 20px;
            font-size: 1rem;
            border-radius: 25px 0 0 25px;
        }
        
        .input-group .form-control:focus {
            box-shadow: none;
            border: none;
        }
        
        .input-group .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 15px 30px;
            font-weight: 600;
            color: white;
            border-radius: 0 25px 25px 0;
            transition: all 0.3s ease;
        }
        
        .input-group .btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .input-group .btn i {
            margin-right: 5px;
        }
        
        /* Action Buttons */
        .action-buttons {
            padding: 15px 25px;
            background: #f8f9fa;
            border-top: 1px solid #e1e1e1;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .btn-action {
            background: white;
            border: 2px solid #e1e1e1;
            padding: 8px 16px;
            border-radius: 10px;
            font-size: 0.85rem;
            color: #666;
            transition: all 0.3s ease;
        }
        
        .btn-action:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .btn-action i {
            margin-right: 5px;
        }
        
        /* Welcome Message */
        .welcome-message {
            text-align: center;
            padding: 30px;
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border-radius: 15px;
            margin-bottom: 20px;
        }
        
        .welcome-message h5 {
            color: #1976d2;
            margin-bottom: 10px;
        }
        
        .welcome-message p {
            color: #555;
            margin: 0;
        }
        
        /* Footer */
        footer {
            background: rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(10px);
            color: white;
            padding: 30px 0;
            margin-top: 40px;
        }
        
        footer .copyright {
            text-align: center;
            color: rgba(255, 255, 255, 0.8);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .chat-container {
                height: 400px;
            }
            
            .message-content {
                max-width: 85%;
            }
            
            .card-header .bot-avatar {
                width: 60px;
                height: 60px;
                font-size: 2rem;
            }
            
            .quick-suggestions {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="fas fa-car me-2"></i>
                RentCar
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">
                            <i class="fas fa-home me-1"></i> Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../cars.php">
                            <i class="fas fa-car me-1"></i> Cars
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="chatbot.php">
                            <i class="fas fa-robot me-1"></i> AI Assistant
                        </a>
                    </li>
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="../booking.php">
                                <i class="fas fa-calendar-check me-1"></i> My Bookings
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-danger" href="../logout.php">
                                <i class="fas fa-sign-out-alt me-1"></i> Logout
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="../login.php">
                                <i class="fas fa-sign-in-alt me-1"></i> Login
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Chat Wrapper -->
    <div class="container chat-wrapper">
        <div class="chat-card">
            <!-- Card Header -->
            <div class="card-header">
                <div class="bot-avatar">
                    <i class="fas fa-robot"></i>
                </div>
                <h4>AI Car Rental Assistant</h4>
                <div class="subtitle">I'm here to help you find the perfect car!</div>
                <div class="status">
                    <span class="dot"></span>
                    Online & Ready to Help
                </div>
            </div>
            
            <!-- Card Body -->
            <div class="card-body">
                <!-- Chat Messages -->
                <div id="chat-container" class="chat-container">
                    <!-- Welcome Message -->
                    <div class="welcome-message">
                        <h5><i class="fas fa-info-circle me-2"></i>How can I help you today?</h5>
                        <p>I can help you with car information, pricing, booking process, and more!</p>
                    </div>
                    
                    <!-- Bot Welcome -->
                    <div class="chat-message bot">
                        <div class="message-avatar">
                            <i class="fas fa-robot"></i>
                        </div>
                        <div class="message-content">
                            Hello! 👋 I'm your AI car rental assistant. I can help you with:
                            <ul class="mb-0 mt-2">
                                <li>🚗 Available cars and pricing</li>
                                <li>📅 Booking information</li>
                                <li>❓ General questions</li>
                                <li>📞 Contact information</li>
                            </ul>
                            <div class="message-time"><?= date('g:i A') ?></div>
                        </div>
                    </div>
                </div>
                
                <!-- Typing Indicator -->
                <div id="typing-indicator" class="typing-indicator">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
                
                <!-- Quick Suggestions -->
                <div class="quick-suggestions">
                    <span class="suggestion-chip" onclick="sendSuggestion('What cars are available?')">
                        <i class="fas fa-car"></i> Available Cars
                    </span>
                    <span class="suggestion-chip" onclick="sendSuggestion('What are your prices?')">
                        <i class="fas fa-dollar-sign"></i> Pricing
                    </span>
                    <span class="suggestion-chip" onclick="sendSuggestion('How do I book a car?')">
                        <i class="fas fa-calendar-check"></i> How to Book
                    </span>
                    <span class="suggestion-chip" onclick="sendSuggestion('Contact information')">
                        <i class="fas fa-phone"></i> Contact
                    </span>
                    <span class="suggestion-chip" onclick="sendSuggestion('Hello')">
                        <i class="fas fa-hand-wave"></i> Say Hi
                    </span>
                </div>
                
                <!-- Input Area -->
                <div class="input-area">
                    <form id="chat-form" class="input-group">
                        <input type="text" 
                               id="user-input" 
                               class="form-control" 
                               placeholder="Type your message here..." 
                               required
                               autocomplete="off">
                        <button type="submit" class="btn">
                            <i class="fas fa-paper-plane"></i>
                            Send
                        </button>
                    </form>
                </div>
                
                <!-- Action Buttons -->
                <div class="action-buttons">
                    <button class="btn-action" onclick="clearChat()">
                        <i class="fas fa-trash"></i> Clear Chat
                    </button>
                    <button class="btn-action" onclick="scrollToBottom()">
                        <i class="fas fa-arrow-down"></i> Scroll to Bottom
                    </button>
                    <a href="../cars.php" class="btn-action">
                        <i class="fas fa-car"></i> Browse Cars
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="copyright">
                <p class="mb-0">&copy; 2024 Car Rental System. All Rights Reserved. | Powered by <i class="fas fa-robot text-warning"></i> AI</p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        // Real data from database
        const carData = {
            available: <?= $available_cars ?>,
            minPrice: <?= $min_price ?>,
            maxPrice: <?= $max_price ?>,
            cars: <?= json_encode($popular_cars) ?>
        };
        
        const chatForm = document.getElementById('chat-form');
        const userInput = document.getElementById('user-input');
        const chatContainer = document.getElementById('chat-container');
        const typingIndicator = document.getElementById('typing-indicator');
        
        // Chat history for context
        let chatHistory = [];
        
        // Send suggestion
        function sendSuggestion(message) {
            userInput.value = message;
            chatForm.dispatchEvent(new Event('submit'));
        }
        
        // Clear chat
        function clearChat() {
            if(confirm('Clear all chat messages?')) {
                chatContainer.innerHTML = `
                    <div class="welcome-message">
                        <h5><i class="fas fa-info-circle me-2"></i>How can I help you today?</h5>
                        <p>I can help you with car information, pricing, booking process, and more!</p>
                    </div>
                    <div class="chat-message bot">
                        <div class="message-avatar"><i class="fas fa-robot"></i></div>
                        <div class="message-content">
                            Chat cleared! How can I help you?
                            <div class="message-time">${getCurrentTime()}</div>
                        </div>
                    </div>
                `;
                chatHistory = [];
                scrollToBottom();
            }
        }
        
        // Scroll to bottom
        function scrollToBottom() {
            chatContainer.scrollTop = chatContainer.scrollHeight;
        }
        
        // Get current time
        function getCurrentTime() {
            return new Date().toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
        }
        
        // Add message to chat
        function addMessage(text, isUser = false) {
            const messageDiv = document.createElement('div');
            messageDiv.className = `chat-message ${isUser ? 'user' : 'bot'}`;
            messageDiv.innerHTML = `
                <div class="message-avatar">
                    <i class="fas ${isUser ? 'fa-user' : 'fa-robot'}"></i>
                </div>
                <div class="message-content">
                    ${text}
                    <div class="message-time">${getCurrentTime()}</div>
                </div>
            `;
            chatContainer.appendChild(messageDiv);
            scrollToBottom();
            
            if(!isUser) {
                chatHistory.push({ role: 'assistant', content: text });
            } else {
                chatHistory.push({ role: 'user', content: text });
            }
        }
        
        // Show typing indicator
        function showTyping() {
            typingIndicator.classList.add('show');
            scrollToBottom();
        }
        
        // Hide typing indicator
        function hideTyping() {
            typingIndicator.classList.remove('show');
        }
        
        // Get AI response
        function getAIResponse(message) {
            const lowerMessage = message.toLowerCase();
            
            // Greeting
            if(lowerMessage.match(/^(hi|hello|hey|greetings|good morning|good afternoon|good evening)/)) {
                const greetings = [
                    "Hello! 👋 How can I help you find your perfect car today?",
                    "Hi there! 😊 What can I assist you with?",
                    "Hey! 🚗 Ready to find your dream car?",
                    "Greetings! 🌟 How may I help you today?"
                ];
                return greetings[Math.floor(Math.random() * greetings.length)];
            }
            
            // Available cars
            if(lowerMessage.includes('available') && (lowerMessage.includes('car') || lowerMessage.includes('vehicle'))) {
                let carList = carData.cars.map(c => `• ${c.make} ${c.model}`).join('<br>');
                return `We currently have <strong>${carData.available} cars available</strong>! Here are some options:<br><br>${carList}<br><br>Visit our <a href="../cars.php" target="_blank">Cars page</a> to see all available vehicles! 🚗`;
            }
            
            // Price/Cost
            if(lowerMessage.includes('price') || lowerMessage.includes('cost') || lowerMessage.includes('rate') || lowerMessage.includes('how much')) {
                return `Our rental prices range from <strong>$${carData.minPrice}/day</strong> to <strong>$${carData.maxPrice}/day</strong> depending on the vehicle. Economy cars start at $${carData.minPrice}/day, while luxury vehicles like Tesla start from $120/day. Check our <a href="../cars.php" target="_blank">Cars page</a> for specific pricing! 💰`;
            }
            
            // Booking
            if(lowerMessage.includes('book') || lowerMessage.includes('rent') || lowerMessage.includes('reserve')) {
                return `To book a car, follow these simple steps:<br><br>
                1️⃣ <strong>Login</strong> to your account (or register if new)<br>
                2️⃣ <strong>Browse</strong> available cars<br>
                3️⃣ <strong>Select</strong> your preferred vehicle<br>
                4️⃣ <strong>Choose</strong> pickup and return dates<br>
                5️⃣ <strong>Confirm</strong> your booking<br><br>
                <a href="../cars.php" class="btn btn-sm btn-primary">Browse Cars Now</a> 📅`;
            }
            
            // Contact/Help
            if(lowerMessage.includes('contact') || lowerMessage.includes('help') || lowerMessage.includes('support') || lowerMessage.includes('phone') || lowerMessage.includes('email')) {
                return `📞 <strong>Phone:</strong> +1 234 567 8900<br>
                📧 <strong>Email:</strong> support@rentcar.com<br>
                📍 <strong>Address:</strong> 123 Rental Street, City<br>
                ⏰ <strong>Hours:</strong> 24/7 Support Available<br><br>
                You can also visit our <a href="../contact.php" target="_blank">Contact page</a>! 🤝`;
            }
            
            // Login/Register
            if(lowerMessage.includes('login') || lowerMessage.includes('sign in') || lowerMessage.includes('account')) {
                return `To login, click the <strong>Login</strong> button in the navigation menu. If you don't have an account, click <strong>Register</strong> to create one - it's free and takes less than 2 minutes! 🔐`;
            }
            
            // Requirements/Documents
            if(lowerMessage.includes('require') || lowerMessage.includes('document') || lowerMessage.includes('license') || lowerMessage.includes('need')) {
                return `To rent a car, you'll need:<br><br>
                ✅ Valid driver's license<br>
                ✅ Credit or debit card<br>
                ✅ Proof of insurance (optional)<br>
                ✅ Minimum age: 21 years<br><br>
                International customers may need an International Driving Permit. 📋`;
            }
            
            // Insurance
            if(lowerMessage.includes('insurance')) {
                return `We offer comprehensive insurance options:<br><br>
                🛡️ <strong>Basic Coverage:</strong> Included in all rentals<br>
                🛡️ <strong>Premium Coverage:</strong> $15/day - Reduced deductible<br>
                🛡️ <strong>Full Protection:</strong> $25/day - Zero deductible<br><br>
                Insurance details are provided during booking. 📄`;
            }
            
            // Cancellation/Refund
            if(lowerMessage.includes('cancel') || lowerMessage.includes('refund') || lowerMessage.includes('change')) {
                return `📋 <strong>Cancellation Policy:</strong><br><br>
                • Free cancellation up to 24 hours before pickup<br>
                • 50% refund for cancellations within 24 hours<br>
                • No refund for no-shows<br><br>
                You can cancel from your <a href="../booking.php" target="_blank">My Bookings</a> page. ↩️`;
            }
            
            // Payment
            if(lowerMessage.includes('payment') || lowerMessage.includes('pay') || lowerMessage.includes('card')) {
                return `💳 <strong>Accepted Payment Methods:</strong><br><br>
                • Visa<br>
                • MasterCard<br>
                • American Express<br>
                • Debit Cards<br>
                • PayPal (online bookings)<br><br>
                Payment is processed securely with SSL encryption. 🔒`;
            }
            
            // Hours/Location
            if(lowerMessage.includes('hour') || lowerMessage.includes('open') || lowerMessage.includes('location') || lowerMessage.includes('where')) {
                return `🕐 <strong>Business Hours:</strong> 24/7 Online Booking<br>
                🏢 <strong>Office Hours:</strong> Mon-Sun 8AM-10PM<br>
                📍 <strong>Location:</strong> 123 Rental Street, Downtown<br><br>
                Airport pickup available upon request! ✈️`;
            }
            
            // Thank you
            if(lowerMessage.includes('thank') || lowerMessage.includes('thanks')) {
                const thanks = [
                    "You're welcome! 😊 Anything else I can help you with?",
                    "Happy to help! 🌟 Let me know if you have more questions!",
                    "My pleasure! 🚗 Ready to assist with anything else!",
                    "Anytime! 😄 Feel free to ask more questions!"
                ];
                return thanks[Math.floor(Math.random() * thanks.length)];
            }
            
            // How are you
            if(lowerMessage.includes('how are you') || lowerMessage.includes('how do you do')) {
                return "I'm doing great, thank you for asking! 🤖✨ Ready to help you find the perfect car. What would you like to know?";
            }
            
            // Default response
            const defaultResponses = [
                "I'm not sure about that specific question. 🤔 Try asking about available cars, prices, booking process, or contact information. You can also visit our <a href="../cars.php" target="_blank">Cars page</a> or <a href="../contact.php" target="_blank">Contact page</a>!",
                "That's a great question! For detailed information, I recommend checking our <a href="../cars.php" target="_blank">Cars page</a> or <a href="../contact.php" target="_blank">Contact page</a>. I can help with questions about availability, pricing, and bookings! 🚗",
                "I'd love to help with that! 🌟 Try asking about:<br>• Available cars<br>• Pricing<br>• How to book<br>• Contact information<br>Or browse our <a href="../cars.php" target="_blank">Cars page</a>!"
            ];
            return defaultResponses[Math.floor(Math.random() * defaultResponses.length)];
        }
        
        // Form submit handler
        chatForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const message = userInput.value.trim();
            
            if(message) {
                // Add user message
                addMessage(message, true);
                userInput.value = '';
                
                // Show typing indicator
                showTyping();
                
                // Simulate AI response delay
                const delay = Math.random() * 1000 + 500; // 500-1500ms
                setTimeout(() => {
                    hideTyping();
                    const response = getAIResponse(message);
                    addMessage(response, false);
                }, delay);
            }
        });
        
        // Enter key to send
        userInput.addEventListener('keypress', function(e) {
            if(e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                chatForm.dispatchEvent(new Event('submit'));
            }
        });
        
        // Focus input on load
        userInput.focus();
        
        // Auto-scroll to bottom on load
        scrollToBottom();
        
        // Add animation to suggestion chips
        document.querySelectorAll('.suggestion-chip').forEach(chip => {
            chip.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-2px)';
            });
            chip.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });
    </script>
</body>
</html>