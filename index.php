  <?php
require_once 'db.php';

// Fetch reviews safely
$stmt = $pdo->prepare("
  SELECT * FROM ratings 
  ORDER BY created_at DESC 
  LIMIT 10
");
$stmt->execute();
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Load environment variables
$envPath = __DIR__ . '/.env';
$dotenv = file_exists($envPath) ? parse_ini_file($envPath) : [];

// Avoid undefined index issues
$googleMapsApiKey = $dotenv['GOOGLE_MAPS_API_KEY'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
 <title>Mr Cliff Tours | Luxury Shuttle Tours Across South Africa</title>
  <meta name="description" content="Mr Cliff Tours offers luxury shuttle tours across South Africa. Book your shuttle today for scenic, group, or private tours.">
  <meta name="robots" content="index, follow">
  <!-- Favicon -->
  <link rel="icon" href="images/logo.jpg" type="image/jpeg">
  <!-- Font Awesome for social icons -->
  <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
   
  <style>
    /* Reset and Base Styles */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: #f9f9f9;
      color: #001F3F;
      line-height: 1.6;
      scroll-behavior: smooth;
    }

    /* HEADER */
    header {
      background-color: #001F3F;
      color: white;
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 15px 40px;
      position: fixed;
      top: 0;
      width: 100%;
      z-index: 1000;
      transition: all 0.3s ease;
    }

    header.scrolled {
      padding: 10px 40px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    
    /* Navigation */
    nav a {
      color: white;
      text-decoration: none;
      margin: 0 15px;
      font-weight: 500;
      position: relative;
      transition: color 0.3s ease;
    }

    nav a:hover {
      color: #FFD700;
    }

    nav a.active {
      color: #FFD700;
    }

    nav a.active::after {
      content: '';
      position: absolute;
      bottom: -5px;
      left: 0;
      width: 100%;
      height: 2px;
      background-color: #FFD700;
    }

    /* Mobile Menu */
    .hamburger {
      display: none;
      cursor: pointer;
      font-size: 24px;
    }

    .mobile-menu {
      display: none;
      position: fixed;
      top: 70px;
      left: 0;
      width: 100%;
      background: #001F3F;
      padding: 20px;
      z-index: 999;
    }

    .mobile-menu.active {
      display: block;
    }

    .mobile-menu a {
      display: block;
      color: white;
      padding: 10px 0;
      border-bottom: 1px solid rgba(255,255,255,0.1);
    }

    /* DATETIME */
    .datetime {
      text-align: center;
      background-color: #007B7F;
      color: white;
      padding: 8px 0;
      font-weight: bold;
      margin-top: 70px;
    }

    /* SLIDESHOW */
    .slideshow {
      position: relative;
      height: 500px;
      overflow: hidden;
    }

    .slide {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      object-fit: cover;
      opacity: 0;
      transition: opacity 1s ease-in-out;
    }

    .slide.active {
      opacity: 1;
    }

    .slideshow-caption {
      position: absolute;
      bottom: 20px;
      left: 50%;
      transform: translateX(-50%);
      background-color: rgba(0,0,0,0.7);
      color: whitesmoke;
      padding: 15px 30px;
      border-radius: 5px;
      font-size: 1.5rem;
      font-weight: bold;
      text-align: center;
    }

    /* MODERN ARROWS */
    .arrow {
      cursor: pointer;
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      width: 60px;
      height: 60px;
      background:transparent;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 24px;
      color: #001F3F;
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
      z-index: 10;
      border: 2px solid white;
    }

    .arrow:hover {
      opacity: 0.8;
      transform: translateY(-50%) scale(1.1);
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
    }

    .arrow:active {
      transform: translateY(-50%) scale(0.95);
    }

    .arrow i {
      transition: transform 0.3s ease;
    }

    .arrow:hover i {
      transform: scale(1.2);
    }

    .prev {
      left: 30px;
    }

    .next {
      right: 30px;
    }

    .arrow-pulse {
      animation: pulse 2s infinite;
    }

    @keyframes pulse {
      0% {
        box-shadow: 0 0 0 0 rgba(255, 215, 0, 0.7);
      }
      70% {
        box-shadow: 0 0 0 10px rgba(255, 215, 0, 0);
      }
      100% {
        box-shadow: 0 0 0 0 rgba(255, 215, 0, 0);
      }
    }

    .dot-container {
      text-align: center;
      margin-top: -30px;
      position: relative;
      z-index: 2;
    }

    .dot {
      height: 12px;
      width: 12px;
      background-color: #bbb;
      display: inline-block;
      border-radius: 50%;
      margin: 0 8px;
      cursor: pointer;
      transition: background 0.3s ease;
    }

    .dot:hover {
      background-color: #999;
    }

    .active-dot { 
      background-color: #FFD700;
      transform: scale(1.2);
    }

    /* SERVICES */
    .services-section {
      padding: 80px 40px;
      text-align: center;
      background: linear-gradient(135deg, #f2f2f2 0%, #ffffff 100%);
    }

    .section-title {
      color: #007B7F;
      margin-bottom: 50px;
      font-size: 2.5rem;
      position: relative;
      display: inline-block;
      
    }

    .section-title::after {
      content: '';
      position: absolute;
      bottom: -10px;
      left: 50%;
      transform: translateX(-50%);
      width: 100px;
      height: 3px;
      background: #FFD700;
      text-align: center;
    }

    .service-container {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 30px;
      max-width: 1200px;
      margin: 0 auto;
    }

    .service-card {
      background: white;
      padding: 30px;
      border-radius: 12px;
      border-top: 6px solid #FFD700;
      box-shadow: 0 10px 30px rgba(0,0,0,0.08);
      transition: all 0.3s ease;
      cursor: pointer;
    }

    .service-card:hover {
      transform: translateY(-10px);
      box-shadow: 0 15px 40px rgba(0,0,0,0.15);
    }

    .service-card h3 {
      margin-bottom: 15px;
      color: #001F3F;
      font-size: 1.5rem;
    }

    .service-card p {
      color: #666;
      font-size: 1rem;
    }

    .service-icon {
      font-size: 40px;
      color: #FFD700;
      margin-bottom: 20px;
    }

    /* ABOUT + CONTACT SIDE BY SIDE */
    .info-section {
      padding: 80px 40px;
      max-width: 1200px;
      margin: 0 auto;
    }

    .info-wrapper {
      display: flex;
      gap: 40px;
      flex-wrap: wrap;
    }

    .info-box {
      flex: 1;
      min-width: 300px;
      background: white;
      padding: 40px;
      border-radius: 12px;
      border-left: 6px solid #FFD700;
      box-shadow: 0 10px 30px rgba(0,0,0,0.08);
      transition: all 0.3s ease;
    }

    .info-box:hover {
      transform: translateY(-5px);
      box-shadow: 0 15px 40px rgba(0,0,0,0.12);
    }

    .info-box h2 {
      margin-bottom: 20px;
      color: #007B7F;
      font-size: 2rem;
    }

    .contact-details p {
      margin: 12px 0;
      font-size: 16px;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .contact-details i {
      color: #007B7F;
      width: 20px;
    }

    /* Testimonials */
    .testimonials-section {
      padding: 80px 40px;
      background: linear-gradient(135deg, #001F3F 0%, #007B7F 100%);
      color: white;
      text-align: center;
    }

    .testimonial-container {
      max-width: 1000px;
      margin: 0 auto;
    }

    .testimonial-slider {
      display: flex;
      overflow-x: auto;
      gap: 30px;
      padding: 20px 0;
      scroll-behavior: smooth;
    }

    .testimonial-card {
      min-width: 300px;
      background: rgba(255,255,255,0.1);
      padding: 30px;
      border-radius: 12px;
      border-top: 4px solid #FFD700;
      backdrop-filter: blur(10px);
    }

    .testimonial-rating {
      color: #FFD700;
      margin-bottom: 15px;
    }

    .testimonial-author {
      display: flex;
      align-items: center;
      gap: 15px;
      margin-top: 20px;
    }

    .author-avatar {
      width: 50px;
      height: 50px;
      border-radius: 50%;
      object-fit: cover;
    }

    /* FARE CALCULATOR */
    .fare-section {
      padding: 60px 40px;
      background: white;
      max-width: 900px;
      margin: 40px auto;
      border-radius: 12px;
      border-left: 6px solid #FFD700;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1);
      text-align: center;
    }

    .fare-section h2 {
      color: #007B7F;
      margin-bottom: 30px;
      text-align: center;
    }

    .whatsapp {
      color: #25D366;
      font-weight: bold;
    }

    .fare-section select,
    .fare-section input {
      width: 100%;
      padding: 12px;
      margin: 10px 0 20px 0;
      border: 1px solid #ccc;
      border-radius: 6px;
      font-size: 16px;
      transition: border 0.3s ease;
    }

    .fare-section select:focus,
    .fare-section input:focus {
      border-color: #007B7F;
      outline: none;
      box-shadow: 0 0 0 2px rgba(0,123,127,0.2);
    }

    .calculate-btn, .book-btn {
      background-color: #FF851B;
      color: white;
      padding: 15px 30px;
      border: none;
      border-radius: 6px;
      cursor: pointer;
      width: 100%;
      font-size: 1.1rem;
      font-weight: bold;
      transition: all 0.3s ease;
      margin-top: 10px;
    }

    .book-btn {
      background-color: #001F3F;
    }

    .book-btn:hover {
      background-color: #007B7F;
      transform: translateY(-2px);
    }

    .calculate-btn:hover {
      background-color: #FF9B42;
      transform: translateY(-2px);
    }

    .fare-result {
      margin-top: 20px;
      padding: 15px;
      background: #f8f9fa;
      border-radius: 6px;
      font-weight: bold;
      color: #001F3F;
      border-left: 4px solid #FFD700;
    }

    .cost-breakdown {
      margin-top: 15px;
      padding: 10px;
      background: #f0f0f0;
      border-radius: 6px;
      font-size: 14px;
      border-left: 4px solid #FFD700;
    }

    /* Contact Form */
    .contact-form {
      max-width: 600px;
      margin: 40px auto;
      background: white;
      padding: 40px;
      border-radius: 12px;
      border-left: 6px solid #FFD700;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }

    .form-group {
      margin-bottom: 20px;
    }

    .form-group label {
      display: block;
      margin-bottom: 5px;
      color: #001F3F;
      font-weight: 500;
    }

    .form-group input,
    .form-group textarea,
    .form-group select {
      width: 100%;
      padding: 12px;
      border: 1px solid #ccc;
      border-radius: 6px;
      font-size: 16px;
    }

    .submit-form {
      background: #001F3F;
      color: white;
      padding: 15px 30px;
      border: none;
      border-radius: 6px;
      cursor: pointer;
      font-weight: bold;
      width: 100%;
      transition: background 0.3s ease;
      border-top: 3px solid #FFD700;
    }

    .submit-form:hover {
      background: #007B7F;
    }

    /* Modal Styles */
    .modal-overlay {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0,0,0,0.5);
      z-index: 2000;
      justify-content: center;
      align-items: center;
    }

    .modal-content {
      background: white;
      padding: 40px;
      border-radius: 12px;
      width: 90%;
      max-width: 500px;
      position: relative;
      animation: modalFadeIn 0.3s ease;
      border-top: 6px solid #FFD700;
    }

    @keyframes modalFadeIn {
      from { opacity: 0; transform: translateY(-20px); }
      to { opacity: 1; transform: translateY(0); }
    }
    .close-modal {
      position: absolute;
      top: 15px;
      right: 15px;
      font-size: 24px;
      cursor: pointer;
      color: #666;
    }

    .modal-content h3 {
      color: #007B7F;
      margin-bottom: 20px;
    }

    .modal-content form {
      display: flex;
      flex-direction: column;
      gap: 15px;
    }

    .modal-content input,
    .modal-content select,
    .modal-content textarea {
      padding: 12px;
      border: 1px solid #ccc;
      border-radius: 6px;
      font-size: 16px;
    }

    .modal-content textarea {
      min-height: 100px;
      resize: vertical;
    }

    .submit-booking {
      background: #001F3F;
      color: white;
      padding: 12px;
      border: none;
      border-radius: 6px;
      cursor: pointer;
      font-weight: bold;
      border-top: 3px solid #FFD700;
    }

    .submit-booking:hover {
      background: #007B7F;
    }

    /* Social Share */
    .social-share {
      text-align: center;
      margin: 20px 0;
    }

    .share-btn {
      background: #001F3F;
      color: white;
      border: none;
      padding: 10px 20px;
      border-radius: 6px;
      margin: 0 5px;
      cursor: pointer;
      transition: background 0.3s ease;
      border-top: 3px solid #FFD700;
    }

    .share-btn:hover {
      background: #007B7F;
    }

    /* FOOTER */
    footer {
      background-color: #001F3F;
      color: white;
      padding: 40px 20px;
      text-align: center;
      border-top: 4px solid #FFD700;
    }

    .social {
      margin-bottom: 20px;
    }

    .social i {
      margin: 0 15px;
      font-size: 24px;
      cursor: pointer;
      color: white;
      transition: all 0.3s ease;
    }

    .social i:hover {
      color: #FFD700;
      transform: translateY(-3px);
    }

    /* Responsive Design */
    @media (max-width: 768px) {
      header {
        padding: 10px 20px;
      }

      .hamburger {
        display: block;
      }

      nav {
        display: none;
      }

      .datetime {
        margin-top: 60px;
        padding: 5px 0;
      }

      .slideshow {
        height: 400px;
      }

      .slideshow-caption {
        font-size: 1.2rem;
        padding: 10px 20px;
      }

      .arrow {
        width: 50px;
        height: 50px;
        font-size: 20px;
      }

      .prev {
        left: 15px;
      }

      .next {
        right: 15px;
      }

      .services-section,
      .info-section,
      .fare-section,
      .testimonials-section {
        padding: 40px 20px;
      }

      .section-title {
        font-size: 2rem;
      }

      .service-container {
        grid-template-columns: 1fr;
      }

      .info-wrapper {
        flex-direction: column;
      }

      .testimonial-card {
        min-width: 250px;
      }
      
      .contact-form {
        padding: 30px 20px;
        margin: 20px;
      }
    }

    @media (max-width: 480px) {
      .slideshow {
        height: 300px;
      }

      .slideshow-caption {
        font-size: 1rem;
        padding: 8px 16px;
      }

      .arrow {
        width: 40px;
        height: 40px;
        font-size: 18px;
      }

      .prev {
        left: 10px;
      }

      .next {
        right: 10px;
      }

      .service-card,
      .info-box {
        padding: 20px;
      }
      
      .share-btn {
        margin: 5px;
        display: block;
        width: 90%;
        margin-left: auto;
        margin-right: auto;
      }
    }

    /* Loading Animation */
    .loading {
      display: inline-block;
      width: 20px;
      height: 20px;
      border: 3px solid #f3f3f3;
      border-top: 3px solid #FFD700;
      border-radius: 50%;
      animation: spin 1s linear infinite;
    }

    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }

    /* Fade-in Animation */
    .fade-in {
      opacity: 0;
      transform: translateY(20px);
      transition: opacity 0.6s ease, transform 0.6s ease;
    }

    .fade-in.visible {
      opacity: 1;
      transform: translateY(0);
    }
    /* Login Modal Styles */
.login-modal {
  display: none;
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0,0,0,0.7);
  z-index: 2001;
  justify-content: center;
  align-items: center;
}

.login-content {
  background: white;
  padding: 40px;
  border-radius: 15px;
  width: 90%;
  max-width: 400px;
  text-align: center;
  animation: modalFadeIn 0.3s ease;
  border-top: 6px solid #FFD700;
}

.login-options {
  display: flex;
  flex-direction: column;
  gap: 20px;
  margin: 30px 0;
}

.login-option {
  padding: 20px;
  border: 2px solid #e0e0e0;
  border-radius: 10px;
  background: #f9f9f9;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 15px;
}

.login-option:hover {
  border-color: #FFD700;
  background: #fff9e6;
  transform: translateY(-3px);
}

.login-option i {
  font-size: 28px;
  color: #007B7F;
}

.option-text h3 {
  margin: 0;
  color: #001F3F;
  font-size: 1.3rem;
}

.option-text p {
  margin: 5px 0 0 0;
  color: #666;
  font-size: 0.9rem;
}

.close-login {
  position: absolute;
  top: 15px;
  right: 15px;
  font-size: 24px;
  cursor: pointer;
  color: #666;
  background: none;
  border: none;
}

.login-footer {
  margin-top: 20px;
  font-size: 0.9rem;
  color: #666;
}
/* Modern Popup Modal */
.modal-popup {
  display: none;
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.5);
  z-index: 3000;
  justify-content: center;
  align-items: center;
  animation: fadeIn 0.3s ease;
}

.popup-content {
  background: white;
  padding: 30px;
  border-radius: 15px;
  width: 90%;
  max-width: 400px;
  text-align: center;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
  animation: slideUp 0.3s ease;
  border-top: 5px solid #FFD700;
}

.popup-icon {
  font-size: 50px;
  margin-bottom: 20px;
}

.popup-icon.success { color: #28a745; }
.popup-icon.error { color: #dc3545; }
.popup-icon.warning { color: #ffc107; }
.popup-icon.info { color: #007B7F; }

.popup-content h3 {
  color: #001F3F;
  margin: 10px 0;
  font-size: 1.5rem;
}

.popup-content p {
  color: #666;
  margin: 15px 0 25px;
  line-height: 1.5;
}

.popup-buttons {
  display: flex;
  gap: 10px;
  justify-content: center;
}

.popup-btn {
  padding: 10px 25px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-weight: 500;
  transition: all 0.3s ease;
  min-width: 100px;
}

.popup-btn.primary {
  background: #001F3F;
  color: white;
  border-top: 3px solid #FFD700;
}

.popup-btn.secondary {
  background: #f8f9fa;
  color: #001F3F;
  border: 1px solid #dee2e6;
}

.popup-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
}

.popup-btn.primary:hover {
  background: #007B7F;
}

.popup-btn.secondary:hover {
  background: #e9ecef;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

@keyframes slideUp {
  from { transform: translateY(30px); opacity: 0; }
  to { transform: translateY(0); opacity: 1; }
}
/* Developer Link in Footer */
.developer-link {
    color: #FFD700;
    text-decoration: none;
    font-weight: bold;
    padding: 2px 6px;
    border-radius: 4px;
    transition: all 0.3s ease;
    position: relative;
}

.developer-link:hover {
    background: rgba(255, 215, 0, 0.1);
    text-decoration: underline;
}

/* Developer Modal */
.developer-modal .developer-content {
    background: white;
    padding: 40px;
    border-radius: 15px;
    width: 90%;
    max-width: 800px;
    max-height: 90vh;
    overflow-y: auto;
    animation: modalFadeIn 0.3s ease;
    border-top: 6px solid #FFD700;
}

.developer-header {
    text-align: center;
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 2px solid #f0f0f0;
}

.developer-logo {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, #001F3F, #007B7F);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
}

.developer-logo i {
    font-size: 40px;
    color: #FFD700;
}

.developer-header h2 {
    color: #001F3F;
    margin: 10px 0;
    font-size: 2rem;
}

.developer-tagline {
    color: #007B7F;
    font-size: 1.1rem;
    font-weight: 500;
}

/* Services Section */
.services-section {
    margin: 30px 0;
    padding: 20px 0;
    border-bottom: 2px solid #f0f0f0;
}

.services-section h3 {
    color: #001F3F;
    margin-bottom: 25px;
    font-size: 1.5rem;
    display: flex;
    align-items: center;
    gap: 10px;
}

.services-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.service-item {
    background: #f8f9fa;
    padding: 25px;
    border-radius: 10px;
    border-left: 4px solid #FFD700;
    transition: all 0.3s ease;
}

.service-item:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    background: white;
}

.service-icon {
    width: 50px;
    height: 50px;
    background: #001F3F;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 15px;
}

.service-icon i {
    font-size: 24px;
    color: #FFD700;
}

.service-item h4 {
    color: #001F3F;
    margin: 10px 0;
    font-size: 1.2rem;
}

.service-item p {
    color: #666;
    font-size: 0.95rem;
    line-height: 1.5;
}

/* Contact Section */
.contact-section {
    margin: 30px 0;
}

.contact-section h3 {
    color: #001F3F;
    margin-bottom: 25px;
    font-size: 1.5rem;
    display: flex;
    align-items: center;
    gap: 10px;
}

.contact-info {
    display: flex;
    flex-direction: column;
    gap: 20px;
    margin-bottom: 30px;
}

.contact-item {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 10px;
    transition: all 0.3s ease;
}

.contact-item:hover {
    background: #e9ecef;
}

.contact-icon {
    width: 50px;
    height: 50px;
    background: #007B7F;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.contact-icon i {
    font-size: 24px;
    color: white;
}

.contact-details h4 {
    color: #001F3F;
    margin: 0 0 5px 0;
    font-size: 1rem;
}

.contact-link {
    color: #007B7F;
    text-decoration: none;
    font-weight: 500;
    transition: color 0.3s ease;
}

.contact-link:hover {
    color: #001F3F;
    text-decoration: underline;
}

.phone-numbers {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
}

.phone-separator {
    color: #666;
    font-size: 0.9rem;
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 15px;
    margin-top: 30px;
    justify-content: center;
}

.action-btn {
    flex: 1;
    padding: 15px 25px;
    border: none;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    min-width: 200px;
}

.email-btn {
    background: #001F3F;
    color: white;
    border-top: 3px solid #FFD700;
}

.whatsapp-btn {
    background: #25D366;
    color: white;
}

.action-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.email-btn:hover {
    background: #007B7F;
}

.whatsapp-btn:hover {
    background: #128C7E;
}

/* Footer Note */
.footer-note {
    text-align: center;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #f0f0f0;
    color: #001F3F;
}

.footer-note .small {
    font-size: 0.9rem;
    color: #666;
    margin-top: 5px;
}

/* Close Button */
.close-developer {
    position: absolute;
    top: 15px;
    right: 15px;
    background: none;
    border: none;
    font-size: 28px;
    cursor: pointer;
    color: #666;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.close-developer:hover {
    background: #f0f0f0;
    color: #001F3F;
}

/* Responsive */
@media (max-width: 768px) {
    .services-grid {
        grid-template-columns: 1fr;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .action-btn {
        min-width: unset;
    }
    
    .contact-item {
        flex-direction: column;
        text-align: center;
    }
    
    .phone-numbers {
        flex-direction: column;
        gap: 5px;
    }
    
    .phone-separator {
        margin: 5px 0;
    }
    
    .developer-content {
        padding: 30px 20px;
    }
}
@keyframes slideInUp {
    from {
        transform: translateY(50px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.developer-modal .developer-content {
    animation: slideInUp 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
/* Add to your existing CSS */
.info-section:not(:last-child) {
  margin-bottom: 40px;
}

.info-section h2.section-title {
  text-align: center;
  color: #007B7F;
  margin-bottom: 40px;
  font-size: 2.5rem;
}

.info-section h2.section-title::after {
  content: '';
  position: absolute;
  bottom: -10px;
  left: 50%;
  transform: translateX(-50%);
  width: 100px;
  height: 3px;
  background: #FFD700;
}
/* QR Image Styles */
.qr-image {
  width: 200px;
  height: 200px;
  border: 2px solid #e0e0e0;
  border-radius: 10px;
  padding: 10px;
  background: white;
  box-shadow: 0 4px 12px rgba(0,0,0,0.1);
  transition: transform 0.3s ease;
}

.qr-image:hover {
  transform: scale(1.02);
}

.qr-container {
  cursor: pointer;
  display: inline-block;
  position: relative;
}

.qr-container:hover::after {
  content: 'Click to preview';
  position: absolute;
  bottom: -25px;
  left: 50%;
  transform: translateX(-50%);
  background: rgba(0,0,0,0.8);
  color: white;
  padding: 4px 8px;
  border-radius: 4px;
  font-size: 12px;
  white-space: nowrap;
}

/* Download Button */
.download-btn {
  background: linear-gradient(135deg, #001F3F, #007B7F) !important;
  color: white;
  margin-top: 15px;
  width: 100%;
  border-top: 3px solid #FFD700 !important;
}

.download-btn:hover {
  background: linear-gradient(135deg, #007B7F, #0099A3) !important;
  transform: translateY(-2px);
}

/* Copy Button Success State */
.copy-link-btn.copied {
  background: #28a745 !important;
  animation: pulse 0.5s ease;
}

@keyframes pulse {
  0% { transform: scale(1); }
  50% { transform: scale(1.05); }
  100% { transform: scale(1); }
}
/* ============================================
   IMPROVED INVITE MODAL CONTAINER STYLES
   ============================================ */


/* Share Buttons Improvements */

/* Footer Improvements */
.invite-footer {
  text-align: center;
  margin-top: 30px;
  padding-top: 25px;
  border-top: 2px solid #f0f0f0;
  color: #666;
  font-size: 0.9rem;
  position: relative;
}

.invite-footer::before {
  content: '';
  position: absolute;
  top: -2px;
  left: 50%;
  transform: translateX(-50%);
  width: 80px;
  height: 3px;
  background: linear-gradient(90deg, #FFD700, #007B7F);
  border-radius: 2px;
}

.invite-footer i {
  color: #007B7F;
  margin-right: 8px;
}

/* Close Button Improvements */
.close-invite {
  position: absolute;
  top: 20px;
  right: 20px;
  background: #f8f9fa;
  border: 2px solid #eaeaea;
  font-size: 24px;
  cursor: pointer;
  color: #666;
  width: 40px;
  height: 40px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.3s ease;
  z-index: 1;
}

.close-invite:hover {
  background: #001F3F;
  color: white;
  border-color: #001F3F;
  transform: rotate(90deg);
}

/* Preview Button */
.preview-btn {
  background: transparent;
  border: 2px solid #eaeaea;
  color: #666;
  padding: 8px 16px;
  border-radius: 8px;
  cursor: pointer;
  font-size: 14px;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 8px;
}

.preview-btn:hover {
  background: #f8f9fa;
  border-color: #007B7F;
  color: #007B7F;
}

/* Animations */
@keyframes modalSlideUp {
  from {
    opacity: 0;
    transform: translateY(50px) scale(0.95);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

@keyframes successPulse {
  0% {
    box-shadow: 0 0 0 0 rgba(40, 167, 69, 0.4);
  }
  70% {
    box-shadow: 0 0 0 10px rgba(40, 167, 69, 0);
  }
  100% {
    box-shadow: 0 0 0 0 rgba(40, 167, 69, 0);
  }
}

/* Scrollbar Styling */
.invite-content::-webkit-scrollbar {
  width: 8px;
}

.invite-content::-webkit-scrollbar-track {
  background: #f1f1f1;
  border-radius: 4px;
}

.invite-content::-webkit-scrollbar-thumb {
  background: linear-gradient(135deg, #001F3F, #007B7F);
  border-radius: 4px;
}

.invite-content::-webkit-scrollbar-thumb:hover {
  background: linear-gradient(135deg, #007B7F, #0099A3);
}

/* Responsive Design */
@media (max-width: 768px) {
  .invite-content {
    padding: 30px 25px;
    max-width: 95%;
  }
  
  .invite-header h2 {
    font-size: 1.8rem;
  }
  
  .invite-subtitle {
    font-size: 1rem;
  }
  
  .invite-body {
    padding: 20px;
  }
  
  .rewards-section .invite-rewards {
    grid-template-columns: 1fr;
    gap: 15px;
  }
  
  .social-share-buttons {
    grid-template-columns: 1fr;
  }
  
  .link-container {
    flex-direction: column;
  }
  
  .copy-link-btn {
    padding: 14px;
    justify-content: center;
  }
  
  .qr-image {
    width: 180px;
    height: 180px;
  }
}

@media (max-width: 480px) {
  .invite-content {
    padding: 25px 20px;
    border-radius: 15px;
  }
  
  .invite-header {
    margin-bottom: 20px;
    padding-bottom: 20px;
  }
  
  .invite-icon {
    width: 70px;
    height: 70px;
  }
  
  .invite-icon i {
    font-size: 32px;
  }
  
  .invite-header h2 {
    font-size: 1.6rem;
  }
  
  .reward-card {
    padding: 20px 15px;
  }
  
  .qr-section .qr-container,
  .share-link-section {
    padding: 20px;
  }
  
  .close-invite {
    top: 15px;
    right: 15px;
    width: 36px;
    height: 36px;
    font-size: 20px;
  }
}

/* FOOTER */
footer {
  background-color: #001F3F;
  color: white;
  padding: 40px 20px;
  text-align: center;
  border-top: 4px solid #FFD700;
}
.footer-link {
  color: #FFD700;
  text-decoration: none;
  font-weight: 600;
}

.footer-link:hover {
  text-decoration: underline;
}
.social {
  margin-bottom: 20px;
  display: flex;
  justify-content: center;
  align-items: center;
  flex-wrap: wrap;
  gap: 20px; /* Add consistent spacing */
}

.social a {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 50px;
  height: 50px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.1);
  transition: all 0.3s ease;
}

.social a:hover {
  background: #FFD700;
  transform: translateY(-3px);
  box-shadow: 0 5px 15px rgba(255, 215, 0, 0.3);
}

.social i {
  font-size: 24px;
  color: white;
}

.social a:hover i {
  color: #001F3F;
}
.brand img {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  object-fit: cover;
  margin-bottom: 10px;
  display: block;
  margin-left: auto;
  margin-right: auto;
  border: 3px solid var(--gold);
}
/* Add to your existing CSS */
.fare-loading {
  text-align: center;
  padding: 20px;
  color: #007B7F;
}

.loading {
  display: inline-block;
  width: 20px;
  height: 20px;
  border: 3px solid #f3f3f3;
  border-top: 3px solid #FFD700;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}
  </style>
   <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "Organization",
    "name": "Mr Cliff Tours",
    "url": "https://www.mrclifftours.co.za",
    "logo": "https://www.mrclifftours.co.za/images/logo.jpg",
    "sameAs": [
      "https://www.facebook.com/MrClifftours"
      
    ]
  }
  
</script>

</head>
<body>

  <header id="main-header">
   <a href="index.php" class="brand" style="text-decoration:none;color:#fff;">
  <img src="images/logo.jpg" alt="Logo">
</a>
    <div class="hamburger" id="hamburger">
      <i class="fas fa-bars"></i>
    </div>

<nav>
  <a href="#" class="active">Home</a>
  <a href="#services">Services</a>
  <a href="#about-section">About</a>
  <a href="#contact-section">Contact</a>
  
  <a href="#" onclick="openLoginModal()">Login</a>
</nav>

<div class="mobile-menu" id="mobile-menu">
  <a href="#" class="active">Home</a>
  <a href="#services">Services</a>
  <a href="#about-section">About</a>
  <a href="#contact-section">Contact</a>

  <a href="#" onclick="openLoginModal()">Login</a>
</div>
  </header>

  <div class="datetime" id="datetime"></div>

  <section class="slideshow">
    <img class="slide active" src="images/slide6.png" alt="Luxury Shuttle">
    <img class="slide" src="images/slide2.png" alt="Comfortable Interior">
    <img class="slide" src="images/slide3.png" alt="Mini Shuttle">
    <img  class="slide" src="images/slide7.jpeg" alt="Mercedes">
    <img  class="slide" src="images/slide4.png" alt="Mercedes">
    <img  class="slide" src="images/slide5.png" alt="Mercedes">
    <img  class="slide" src="images/slide1.png" alt="Mercedes">
    <img  class="slide" src="images/slide8.png" alt="Mercedes">
    
    <div class="arrow prev arrow-pulse" onclick="plusSlides(-1)">
      <i class="fas fa-chevron-left"></i>
    </div>
    <div class="arrow next arrow-pulse" onclick="plusSlides(1)">
      <i class="fas fa-chevron-right"></i>
    </div>
    
    <div class="slideshow-caption">Comfort. Safety. Experience.</div>
  </section>

  <div class="dot-container">
    <span class="dot active-dot" onclick="currentSlide(1)"></span>
    <span class="dot" onclick="currentSlide(2)"></span>
    <span class="dot" onclick="currentSlide(3)"></span>
  </div>

  <section class="services-section fade-in" id="services">
    <h2 class="section-title">Our Shuttle Services</h2>
    <div class="service-container">
      <div class="service-card">
        <div class="service-icon">
          <i class="fas fa-plane"></i>
        </div>
        <h3>Airport Transfers</h3>
        <p>Reliable pick up and drop off from all major airports with flight tracking.</p>
      </div>
      <div class="service-card">
        <div class="service-icon">
          <i class="fas fa-globe-africa"></i>
        </div>
        <h3>Cross-Border Trips</h3>
        <p>Secure regional travel with comfort, safety, and border assistance.</p>
      </div>
      <div class="service-card">
        <div class="service-icon">
          <i class="fas fa-car"></i>
        </div>
        <h3>Private Shuttle Hire</h3>
        <p>Book our 4-seater or 7-seater vehicles for any trip with professional drivers.</p>
      </div>
      <div class="service-card">
        <div class="service-icon">
          <i class="fas fa-shipping-fast"></i>
        </div>
        <h3>Courier & Deliveries</h3>
        <p>We deliver parcels safely and on time across the region.</p>
      </div>
    </div>
  </section>

<div class="modal-overlay login-modal" id="login-modal">
  <div class="login-content">
    <button class="close-login" onclick="closeLoginModal()">&times;</button>
    
    <div style="margin-bottom: 20px;">
      <i class="fas fa-user-circle" style="font-size: 60px; color: #007B7F; margin-bottom: 15px;"></i>
      <h2 style="color: #007B7F; margin: 0;">Welcome Back!</h2>
      <p style="color: #666; margin-top: 5px;">Please select your login type</p>
    </div>
    
    <div class="login-options">
      <div class="login-option" onclick="selectClientLogin()">
        <i class="fas fa-user"></i>
        <div class="option-text">
          <h3>Client Login</h3>
          <p>Book shuttles, manage trips</p>
        </div>
        <i class="fas fa-chevron-right"></i>
      </div>
      
      <div class="login-option" onclick="selectAdminLogin()">
        <i class="fas fa-user-shield"></i>
        <div class="option-text">
          <h3>Admin Login</h3>
          <p>Manage bookings, drivers, reports</p>
        </div>
        <i class="fas fa-chevron-right"></i>
      </div>
    </div>
    
    <div class="login-footer">

    </div>
  </div>
</div>

  <section class="testimonials-section fade-in" id="testimonials">
    <h2 class="section-title" style="color: white;">Customer Reviews</h2>
    <div class="testimonial-container">
      <div class="testimonial-slider" id="testimonial-slider">
        <?php if (!empty($reviews)): ?>
  <?php foreach ($reviews as $review): ?>
    <div class="testimonial-card">

      <div class="testimonial-rating">
        <?php
          for ($i = 1; $i <= 5; $i++) {
            echo $i <= (int)$review['rating']
              ? '<i class="fas fa-star"></i>'
              : '<i class="far fa-star"></i>';
          }
        ?>
      </div>

      <p>
        "<?= htmlspecialchars($review['comment']) ?>"
      </p>

      <div class="testimonial-author">
        <img
          src="https://ui-avatars.com/api/?name=<?= urlencode($review['name']) ?>&background=FFD700&color=001F3F"
          class="author-avatar"
          alt="Customer"
        >
        <div>
          <h4><?= htmlspecialchars($review['name']) ?></h4>
          <small><?= date('d M Y', strtotime($review['created_at'])) ?></small>
        </div>
      </div>

    </div>
  <?php endforeach; ?>
<?php else: ?>
  <p style="color:white;">No reviews yet.</p>
<?php endif; ?>

    </div>
  </section>

<section class="fare-section fade-in" id="fare">
  <h2 class="section-title">Fare Calculator</h2>

  <div class="form-group">
    <label>Pickup Location</label>
    <input type="text" id="pickup-fare" placeholder="Enter pickup location">
  </div>

  <div class="form-group">
    <label>Destination</label>
    <input type="text" id="destination-fare" placeholder="Enter destination">
  </div>

  <div class="form-group">
    <label>Select Vehicle</label>
    <select id="vehicle-fare">
      <option value="">Choose vehicle</option>
      <option value="Economy Sedan">Economy Sedan</option>
      <option value="C-Class">C-Class</option>
      <option value="C-Class Executive">C-Class Executive</option>
      <option value="GLE">GLE</option>
      <option value="7-Seater">7-Seater</option>
    </select>
  </div>

  <div class="form-group">
    <label>Distance (km)</label>
    <input type="number" id="distance-fare" placeholder="Distance will auto-fill" readonly>
  </div>

  <button class="calculate-btn" onclick="calculateFare()">Calculate Fare</button>

  <div class="fare-result" id="fare-result"></div>
  <a href="login.html">
    <button class="book-btn">Book Now</button>
  </a>
</section>

<section class="info-section fade-in" id="about-section">
  <div class="info-wrapper">
    <div class="info-box">
      <h2>Our Mission</h2>
      <p>To provide safe, reliable, and comfortable transport solutions that connect people and places, creating memorable travel experiences.</p>
      <h2>Our Vision</h2>
      <p>To become a trusted travel partner across Southern Africa by combining modern comfort, safety, and friendly service in every journey.</p>
    </div>
    <div class="info-box">
      <h2>Why Choose Us?</h2>
      <p><strong>✓ Safety First:</strong> All vehicles regularly serviced and insured.</p>
      <p><strong>✓ Professional Drivers:</strong> Experienced, licensed, and courteous.</p>
      <p><strong>✓ 24/7 Support:</strong> We're always available to assist you.</p>
      <p><strong>✓ Competitive Pricing:</strong> Transparent fares with no hidden costs.</p>
    </div>
  </div>
</section>

<section class="info-section fade-in" id="contact-section">
  <div class="info-wrapper">
    <div class="info-box">
      <h2>Contact Us</h2>
      <div class="contact-details">
        <p><i class="fas fa-phone"></i> <strong>Phone:</strong> 062 724 7095</p>
        <p><i class="fas fa-envelope"></i> <strong>Email:</strong> info@mrclifftours.co.za</p>
        <p><i class="fab fa-whatsapp"></i> <strong>WhatsApp:</strong> <span class="whatsapp">062 724 7095</span></p>
        <p><i class="fas fa-map-marker-alt"></i> <strong>Location:</strong> Johannesburg, South Africa</p>
      </div>
    </div>
    <div class="info-box">
      <h2>Business Hours</h2>
      <div class="contact-details">
        <p><i class="fas fa-clock"></i> <strong>Monday - Friday:</strong> 6:00 AM - 10:00 PM</p>
        <p><i class="fas fa-clock"></i> <strong>Saturday:</strong> 7:00 AM - 9:00 PM</p>
        <p><i class="fas fa-clock"></i> <strong>Sunday:</strong> 8:00 AM - 8:00 PM</p>
        <p><i class="fas fa-exclamation-circle"></i> <strong>Emergency:</strong> 24/7 Available</p>
      </div>
    </div>
  </div>
</section>

  <footer>

    <div class="social">
        <a href="https://www.facebook.com/profile.php?id=61571791733234" >
            <i class="fab fa-facebook-f"></i>
        </a>
        <a href="#"><i class="fab fa-twitter"></i></a>
        <a href="#"><i class="fab fa-instagram"></i></a>
        <a href="https://wa.me/27627247095"><i class="fab fa-whatsapp"></i></a>
    </div>
    <p>
        Developed By 
      <a href="https://takalani-matodzi.github.io/matodzi-innovators/" 
     target="_blank" 
     class="footer-link">
     Matodzi Innovators
  </a>
        | © 2025 Mr Cliff Tours | All Rights Reserved | 2016/228106/07
    </p>

   
   
</footer>

<div class="modal-popup" id="popup-modal">
  <div class="popup-content">
    <div class="popup-icon" id="popup-icon">
      <i class="fas fa-info-circle"></i>
    </div>
    <h3 id="popup-title">Notification</h3>
    <p id="popup-message">This is a message.</p>
    <div class="popup-buttons">
      <button class="popup-btn primary" id="popup-confirm">OK</button>
    </div>
  </div>
</div>
<script src="https://maps.googleapis.com/maps/api/js?key=<?php echo $googleMapsApiKey; ?>&libraries=places"></script>
  
<script>
 
    function updateDateTime() {
      const now = new Date();
      document.getElementById('datetime').textContent =
        now.toLocaleDateString('en-US', { 
          weekday: 'long', 
          year: 'numeric', 
          month: 'long', 
          day: 'numeric' 
        }) + " | " + now.toLocaleTimeString();
    }
    setInterval(updateDateTime, 1000);
    updateDateTime();

    let slideIndex = 1;
    let slideInterval;

    function showSlides(n) {
  let i;
  const slides = document.getElementsByClassName("slide");
  const dots = document.getElementsByClassName("dot");
  const totalSlides = slides.length;
  
  if (n > totalSlides) slideIndex = 1;
  if (n < 1) slideIndex = totalSlides;
  
  for (i = 0; i < slides.length; i++) {
    slides[i].classList.remove("active");
  }
  
  for (i = 0; i < dots.length; i++) {
    dots[i].classList.remove("active-dot");
  }
 
  slides[slideIndex - 1].classList.add("active");
  if (dots[slideIndex - 1]) {
    dots[slideIndex - 1].classList.add("active-dot");
  }
}

function createDots() {
  const slides = document.getElementsByClassName("slide");
  const dotContainer = document.querySelector('.dot-container');
  

  dotContainer.innerHTML = '';
 
  for (let i = 0; i < slides.length; i++) {
    const dot = document.createElement('span');
    dot.className = 'dot';
    if (i === 0) dot.classList.add('active-dot');
    dot.onclick = () => currentSlide(i + 1);
    dotContainer.appendChild(dot);
  }
}

document.addEventListener('DOMContentLoaded', function() {
  createDots();

});
    function plusSlides(n) {
  clearInterval(slideInterval);

  const slides = document.getElementsByClassName("slide");
  const totalSlides = slides.length;
  
  slideIndex = ((slideIndex + n - 1) % totalSlides + totalSlides) % totalSlides + 1;
  
  showSlides(slideIndex);
  startSlideShow();

  const arrow = event.target.closest('.arrow');
  if (arrow) {
    arrow.classList.add('clicked');
    setTimeout(() => arrow.classList.remove('clicked'), 300);
  }
}

    function currentSlide(n) {
      clearInterval(slideInterval);
      showSlides(slideIndex = n);
      startSlideShow();
    }

    function startSlideShow() {
      clearInterval(slideInterval);
      slideInterval = setInterval(() => {
        plusSlides(1);
      }, 5000);
    }

    startSlideShow();

    window.addEventListener('scroll', function() {
      const header = document.getElementById('main-header');
      if (window.scrollY > 50) {
        header.classList.add('scrolled');
      } else {
        header.classList.remove('scrolled');
      }
      
      updateActiveNav();
    });

    const hamburger = document.getElementById('hamburger');
    const mobileMenu = document.getElementById('mobile-menu');

    hamburger.addEventListener('click', function() {
      mobileMenu.classList.toggle('active');
      hamburger.innerHTML = mobileMenu.classList.contains('active') ? 
        '<i class="fas fa-times"></i>' : '<i class="fas fa-bars"></i>';
    });

    mobileMenu.querySelectorAll('a').forEach(link => {
      link.addEventListener('click', () => {
        mobileMenu.classList.remove('active');
        hamburger.innerHTML = '<i class="fas fa-bars"></i>';
      });
    });

    function updateActiveNav() {
      const sections = document.querySelectorAll('section[id]');
      const navLinks = document.querySelectorAll('nav a:not([onclick]), .mobile-menu a:not([onclick])');
      
      if (window.scrollY < 150) {
        navLinks.forEach(link => {
          link.classList.remove('active');
          if (link.getAttribute('href') === '#' || link.textContent === 'Home') {
            link.classList.add('active');
          }
        });
        return;
      }
      
      let currentSection = '';
      let closestSection = null;
      let closestDistance = Infinity;
      
      sections.forEach(section => {
        const sectionTop = section.offsetTop - 100;
        const sectionHeight = section.clientHeight;
        
        if (window.scrollY >= sectionTop && window.scrollY < sectionTop + sectionHeight) {
          currentSection = section.getAttribute('id');
        }
        
        const distance = Math.abs(sectionTop - window.scrollY);
        if (distance < closestDistance) {
          closestDistance = distance;
          closestSection = section.getAttribute('id');
        }
      });
      
      const activeSection = currentSection || closestSection;
      
      navLinks.forEach(link => {
        link.classList.remove('active');
        const href = link.getAttribute('href');
        
        if (href === `#${activeSection}` || 
            (href === '#' && activeSection === undefined)) {
          link.classList.add('active');
        }
      });
    }

    document.querySelectorAll('nav a:not([onclick]), .mobile-menu a:not([onclick])').forEach(anchor => {
      anchor.addEventListener('click', function(e) {
        e.preventDefault();
        
        const targetId = this.getAttribute('href');
        
        document.querySelectorAll('nav a:not([onclick]), .mobile-menu a:not([onclick])').forEach(link => {
          link.classList.remove('active');
        });
        
        this.classList.add('active');
        
        if (targetId === '#') {
          window.scrollTo({
            top: 0,
            behavior: 'smooth'
          });
        } else {
          const targetElement = document.querySelector(targetId);
          if (targetElement) {
            window.scrollTo({
              top: targetElement.offsetTop - 80,
              behavior: 'smooth'
            });
          }
        }
     
        if (mobileMenu.classList.contains('active')) {
          mobileMenu.classList.remove('active');
          hamburger.innerHTML = '<i class="fas fa-bars"></i>';
        }
      });
    });

    function shareOnFacebook() {
      const url = encodeURIComponent(window.location.href);
      window.open(`https://www.facebook.com/sharer/sharer.php?u=${url}`, '_blank');
    }

    function shareOnTwitter() {
      const text = encodeURIComponent("Check out Mr Cliff Tours - Reliable shuttle services!");
      const url = encodeURIComponent(window.location.href);
      window.open(`https://twitter.com/intent/tweet?text=${text}&url=${url}`, '_blank');
    }

    function shareOnWhatsApp() {
      const text = encodeURIComponent("Check out Mr Cliff Tours - Reliable shuttle services! " + window.location.href);
      window.open(`https://wa.me/?text=${text}`, '_blank');
    }

    const observerOptions = {
      threshold: 0.1,
      rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('visible');
        }
      });
    }, observerOptions);

    document.querySelectorAll('.fade-in').forEach(element => {
      observer.observe(element);
    });

    let testimonialIndex = 0;
    const testimonialSlider = document.getElementById('testimonial-slider');
    
    function scrollTestimonials() {
      testimonialIndex++;
      if (testimonialIndex >= testimonialSlider.children.length) {
        testimonialIndex = 0;
      }
      
      const cardWidth = testimonialSlider.children[0].offsetWidth + 30;
      testimonialSlider.scrollTo({
        left: testimonialIndex * cardWidth,
        behavior: 'smooth'
      });
    }

    setInterval(scrollTestimonials, 8000);

    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        closeBookingModal();
      }
      
      if (e.key === 'ArrowLeft') {
        plusSlides(-1);
      }
      
      if (e.key === 'ArrowRight') {
        plusSlides(1);
      }
    });

    window.onload = function() {

      document.querySelectorAll('.fade-in').forEach(element => {
        const rect = element.getBoundingClientRect();
        if (rect.top < window.innerHeight && rect.bottom > 0) {
          element.classList.add('visible');
        }
      });
    };

    function openLoginModal() {
      event.preventDefault();
    
      document.querySelectorAll('nav a, .mobile-menu a').forEach(link => {
        link.classList.remove('active');
      });
      
   
      event.target.closest('a').classList.add('active');
      
      document.getElementById('login-modal').style.display = 'flex';
    }

    function closeLoginModal() {
      document.getElementById('login-modal').style.display = 'none';
 
      setTimeout(() => {
        document.querySelectorAll('nav a, .mobile-menu a').forEach(link => {
          if (link.onclick && link.onclick.toString().includes('openLoginModal')) {
            link.classList.remove('active');
          }
        });
        updateActiveNav(); 
      }, 100);
    }

    function selectClientLogin() {
      window.location.href = 'login.html?type=client';
    }

    function selectAdminLogin() {
      window.location.href = 'admin_login.php';
    }

    document.getElementById('login-modal').addEventListener('click', function(e) {
      if (e.target === this) {
        closeLoginModal();
      }
    });

    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        closeLoginModal();
      }
    });

    let pickupInput = document.getElementById('pickup-fare');
    let destinationInput = document.getElementById('destination-fare');
    let distanceInput = document.getElementById('distance-fare');

    new google.maps.places.Autocomplete(pickupInput);
    new google.maps.places.Autocomplete(destinationInput);

    async function updateDistance() {
      const pickup = pickupInput.value.trim();
      const destination = destinationInput.value.trim();
      if (!pickup || !destination) return;

      const service = new google.maps.DistanceMatrixService();
      service.getDistanceMatrix(
        {
          origins: [pickup],
          destinations: [destination],
          travelMode: 'DRIVING',
          unitSystem: google.maps.UnitSystem.METRIC
        },
        (response, status) => {
          if (status === 'OK') {
            const distanceValue = response.rows[0].elements[0].distance.value; 
            distanceInput.value = (distanceValue / 1000).toFixed(1); 
          } else {
            showPopup('error', 'Distance Error', 'Unable to calculate distance. Please try again.');
          }
        }
      );
    }

    const pickupAutocomplete = new google.maps.places.Autocomplete(pickupInput);
    const destinationAutocomplete = new google.maps.places.Autocomplete(destinationInput);

    pickupAutocomplete.addListener('place_changed', updateDistance);
    destinationAutocomplete.addListener('place_changed', updateDistance);

    function calculateFare() {
      const distance_km = parseFloat(distanceInput.value);
      const vehicle_type = document.getElementById('vehicle-fare').value;
      
      if (!distance_km || !vehicle_type) {
        showPopup('warning', 'Missing Information', 'Please select a vehicle and ensure valid distance is calculated.');
        return;
      }

      let fare = 0;
      if(distance_km < 20){
        fare = { "Economy Sedan":450, "C-Class":600, "C-Class Executive":700, "GLE":800, "7-Seater":900 }[vehicle_type];
      } else if(distance_km < 40){
        fare = { "Economy Sedan":550, "C-Class":800, "C-Class Executive":900, "GLE":1000, "7-Seater":1100 }[vehicle_type];
      } else if(distance_km < 60){
        fare = { "Economy Sedan":650, "C-Class":1000, "C-Class Executive":1100, "GLE":1200, "7-Seater":1300 }[vehicle_type];
      } else if(distance_km < 80){
        fare = { "Economy Sedan":800, "C-Class":1200, "C-Class Executive":1300, "GLE":1400, "7-Seater":1500 }[vehicle_type];
      } else if(distance_km < 100){
        fare = { "Economy Sedan":1000, "C-Class":1400, "C-Class Executive":1500, "GLE":1600, "7-Seater":1700 }[vehicle_type];
      } else {
        fare = { "Economy Sedan":1000 + distance_km*10, "C-Class":1400 + distance_km*11, "C-Class Executive":1500 + distance_km*12, "GLE":1600 + distance_km*15, "7-Seater":1700 + distance_km*15 }[vehicle_type];
      }

      document.getElementById('fare-result').innerHTML = `Estimated Fare: R${fare.toFixed(2)}`;
    }

    function showPopup(type, title, message, callback = null) {
      const popup = document.getElementById('popup-modal');
      const icon = document.getElementById('popup-icon');
      const titleEl = document.getElementById('popup-title');
      const messageEl = document.getElementById('popup-message');
      const confirmBtn = document.getElementById('popup-confirm');
   
      const icons = {
        success: '<i class="fas fa-check-circle"></i>',
        error: '<i class="fas fa-exclamation-circle"></i>',
        warning: '<i class="fas fa-exclamation-triangle"></i>',
        info: '<i class="fas fa-info-circle"></i>'
      };
      
      icon.className = 'popup-icon ' + type;
      icon.innerHTML = icons[type] || icons.info;
     
      titleEl.textContent = title;
      messageEl.textContent = message;
      
      popup.style.display = 'flex';
      
      confirmBtn.onclick = function() {
        closePopup();
        if (callback) callback();
      };
      
      popup.onclick = function(e) {
        if (e.target === popup) {
          closePopup();
          if (callback) callback();
        }
      };
      
      document.addEventListener('keydown', function closeOnEsc(e) {
        if (e.key === 'Escape') {
          closePopup();
          document.removeEventListener('keydown', closeOnEsc);
          if (callback) callback();
        }
      });
    }

    function closePopup() {
      document.getElementById('popup-modal').style.display = 'none';
    }

    function showConfirm(title, message, confirmCallback, cancelCallback = null) {
      const popup = document.getElementById('popup-modal');
      const icon = document.getElementById('popup-icon');
      const titleEl = document.getElementById('popup-title');
      const messageEl = document.getElementById('popup-message');
      const confirmBtn = document.getElementById('popup-confirm');
      
      let buttonsHTML = `
        <button class="popup-btn secondary" id="popup-cancel">Cancel</button>
        <button class="popup-btn primary" id="popup-confirm">Confirm</button>
      `;
      
      document.querySelector('.popup-buttons').innerHTML = buttonsHTML;
      
      icon.className = 'popup-icon warning';
      icon.innerHTML = '<i class="fas fa-question-circle"></i>';
      titleEl.textContent = title;
      messageEl.textContent = message;
      
      popup.style.display = 'flex';
      
      document.getElementById('popup-confirm').onclick = function() {
        closePopup();
        if (confirmCallback) confirmCallback();
      };
      
      document.getElementById('popup-cancel').onclick = function() {
        closePopup();
        if (cancelCallback) cancelCallback();
      };
      
      const originalButtons = '<button class="popup-btn primary" id="popup-confirm">OK</button>';
      popup.addEventListener('click', function restoreButtons(e) {
        if (e.target === popup) {
          document.querySelector('.popup-buttons').innerHTML = originalButtons;
          popup.removeEventListener('click', restoreButtons);
        }
      });
    }

    function showDeveloperModal() {
        event.preventDefault();
        document.getElementById('developer-modal').style.display = 'flex';
    }

    function closeDeveloperModal() {
        document.getElementById('developer-modal').style.display = 'none';
    }

    function emailDeveloper() {
        const subject = encodeURIComponent("Business Inquiry - Digital Solutions");
        const body = encodeURIComponent("Hello Matodzi Innovators,\n\nI'm interested in discussing digital solutions for my business.\n\nBest regards,");
        window.location.href = `mailto:matodzitakalani0@gmail.com?subject=${subject}&body=${body}`;
    }

    function whatsappDeveloper() {
        const message = encodeURIComponent("Hello Matodzi Innovators, I saw your portfolio on Mr Cliff Tours and would like to discuss a digital project.");
        window.open(`https://wa.me/270750288543?text=${message}`, '_blank');
    }

    document.getElementById('developer-modal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeDeveloperModal();
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeDeveloperModal();
        }
    });
    document.querySelectorAll('.contact-link[href^="tel:"]').forEach(link => {
        link.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    });
</script>

</body>
</html>
