<?php
session_start();

// Log session data for debugging
error_log("Session data in products.php: " . json_encode($_SESSION));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="shortcut icon" href="img/JKL.png">
    <meta name="author" content="CodePixar">
    <meta name="description" content="">
    <meta name="keywords" content="">
    <meta charset="UTF-8">
    <title>JKL VinceFurniture</title>
    <link rel="stylesheet" href="css/linearicons.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <link rel="stylesheet" href="css/themify-icons.css">
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="css/owl.carousel.css">
    <link rel="stylesheet" href="css/nice-select.css">
    <link rel="stylesheet" href="css/nouislider.min.css">
    <link rel="stylesheet" href="css/ion.rangeSlider.css" />
    <link rel="stylesheet" href="css/ion.rangeSlider.skinFlat.css" />
    <link rel="stylesheet" href="css/magnific-popup.css">
    <link rel="stylesheet" href="css/main.css">
    <link rel="stylesheet" href="css/products.css">
</head>

<body id="category">
    <header class="header_area sticky-header">
        <div class="main_menu">
            <nav class="navbar navbar-expand-lg navbar-light main_box">
                <div class="container">
                    <a class="navbar-brand logo_h" href="index.html"><img src="img/JKL.png" alt="JKL Home & Build Logo" class="logo">
                        <span class="site-name"> <strong>Vince Furniture</strong></span></a>
                    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent"
                     aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                        <span class="icon-bar"></span>
                        <span class="icon-bar"></span>
                        <span class="icon-bar"></span>
                    </button>
                    <div class="collapse navbar-collapse offset" id="navbarSupportedContent">
                        <ul class="nav navbar-nav menu_nav ml-auto">
                            <li class="nav-item"><a class="nav-link" href="index.html">Home</a></li>
                            <li class="nav-item active"><a class="nav-link" href="products.php">Products</a></li>	
                            <li class="nav-item"><a class="nav-link" href="about.html">About</a></li>
                            <li class="nav-item"><a class="nav-link" href="contact.html">Contact</a></li>
                            <li class="nav-item"><a class="nav-link" href="CUSTOMER/customer.php">Log in</a></li>
                        </ul>
                    </div>
                </div>
            </nav>
        </div>
    </header>
    
    <section class="banner-area organic-breadcrumb">
        <div class="container">
            <div class="breadcrumb-banner d-flex flex-wrap align-items-center justify-content-end">
                <div class="col-first">
                    <h1>Product Category</h1>
                    <nav class="d-flex align-items-center">
                        <a href="index.html">Home<span class="lnr lnr-arrow-right"></span></a>
                        <a href="#">Product<span class="lnr lnr-arrow-right"></span></a>
                        <a href="category.html">Furniture Category</a>
                    </nav>
                </div>
            </div>
        </div>
    </section>
    <!-- End Banner Area -->

    <!-- START PRIMARY  -->
    <main class="container" style="margin-top: 3rem;">
        <div class="search-filter-container">
            <div class="search-box-container">
                <div class="search-box">
                    <input type="text" id="search-input" placeholder="Search for furniture...">
                    <button class="clear-search" id="clear-search">×</button>
                </div>
                <button class="search-button" id="search-button">Search</button>
            </div>
            
            <div class="filters">
                <div class="filter-group">
                    <label for="category-filter">Category</label>
                    <select id="category-filter">
                        <option value="all">All Categories</option>
                        <option value="bed">Bed</option>
                        <option value="wardrobe">Wardrobe</option>
                        <option value="kitchen_cabinet">Kitchen Cabinet</option>
                        <option value="table_chairs">Table & Chairs</option>
                        <option value="sala_set">Sala Set</option>
                        <option value="door">Door</option>
                        <option value="parquet">Parquet</option>
                        <option value="window">Window</option>
                        <option value="window_grill">Window Grill</option>
                        <option value="gate">Gate</option>
                        <option value="railings">Railings</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="size-filter">Size of the place</label>
                    <select id="size-filter">
                        <option value="all">All Sizes</option>
                        <option value="small">Small (Studio/Condo size)</option>
                        <option value="medium">Medium (Standard home size)</option>
                        <option value="large">Large (Spacious/Custom size)</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="sort-filter">Sort By</label>
                    <select id="sort-filter">
                        <option value="all">All Products</option>
                        <option value="popular">Most Popular</option>
                        <option value="name">Name: A-Z</option>
                    </select>
                </div>
            </div>
        </div>
        
        <div class="Products-grid" id="Products-container">
            <!-- Products will be populated by JavaScript -->
        </div>
    </main>
    <!-- Product Detail Modal -->
    <div id="Product-modal" class="modal">
        <div class="modal-content">
            <span class="close-btn" id="close-modal">×</span>
            <div id="Product-detail" class="Product-detail">
                <!-- Product detail content will be populated by JavaScript -->
            </div>
        </div>
    </div>
    <!-- END PRIMARY  -->

    <!-- START FOOTER -->
    <footer class="footer-area section_gap">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="single-footer-widget">
                        <h6>About Us</h6>
                        <p>
                            Vince Furniture offers high-quality, custom-made furniture for homes and offices. 
                            We specialize in wooden furniture, interior works, and metal/stainless products.
                        </p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 col-sm-6">
                    <div class="single-footer-widget">
                        <h6>Newsletter</h6>
                        <p>Stay updated with our latest offers</p>
                        <div id="mc_embed_signup">
                            <form target="_blank" novalidate="true" action="https://spondonit.us12.list-manage.com/subscribe/post?u=1462626880ade1ac87bd9c93a&id=92a4423d01"
                                method="get" class="form-inline">
                                <div class="d-flex flex-row">
                                    <input class="form-control" name="EMAIL" placeholder="Enter Email" 
                                        onfocus="this.placeholder = ''" onblur="this.placeholder = 'Enter Email'"
                                        required type="email">
                                    <button class="click-btn btn btn-default">
                                        <i class="fa fa-long-arrow-right" aria-hidden="true"></i>
                                    </button>
                                    <div style="position: absolute; left: -5000px;">
                                        <input name="b_36c4fd991d266f23781ded980_aefe40901a" tabindex="-1" value="" type="text">
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="single-footer-widget mail-chimp">
                        <h6 class="mb-20">Instagram Feed</h6>
                        <ul class="instafeed d-flex flex-wrap">
                            <li><img src="img/i1.jpg" alt="Furniture design"></li>
                            <li><img src="img/i2.jpg" alt="Furniture design"></li>
                            <li><img src="img/i3.jpg" alt="Furniture design"></li>
                            <li><img src="img/i4.jpg" alt="Furniture design"></li>
                            <li><img src="img/i5.jpg" alt="Furniture design"></li>
                            <li><img src="img/i6.jpg" alt="Furniture design"></li>
                            <li><img src="img/i7.jpg" alt="Furniture design"></li>
                            <li><img src="img/i8.jpg" alt="Furniture design"></li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-2 col-md-6 col-sm-6">
                    <div class="single-footer-widget">
                        <h6>Follow Us</h6>
                        <p>Let us be social</p>
                        <div class="footer-social d-flex align-items-center">
                            <a href="#" aria-label="Facebook"><i class="fa fa-facebook"></i></a>
                            <a href="#" aria-label="Twitter"><i class="fa fa-twitter"></i></a>
                            <a href="#" aria-label="Instagram"><i class="fa fa-instagram"></i></a>
                            <a href="#" aria-label="Pinterest"><i class="fa fa-pinterest"></i></a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="footer-bottom d-flex justify-content-center align-items-center flex-wrap">
                <p class="footer-text m-0">
                    Copyright ©<script>document.write(new Date().getFullYear());</script> 
                    All rights reserved | Vince Furniture
                </p>
            </div>
        </div>
    </footer>
    <!-- END FOOTER -->

    <script>
        // Sample data for Products
        const Products = [
            {
                id: 1,
                title: "Single Bed Package",
                category: "bed",
                description: "Complete package for a single bed including frame, mattress, and headboard. Perfect for small spaces.",
                image: "img/packages/1.jpg",
                size: "small",
                popular: false
            },
            {
                id: 2,
                title: "Double Bed Package",
                category: "bed",
                description: "Everything you need for a double bed setup, including premium mattress and storage options.",
                image: "img/packages/7.jpg",
                size: "medium",
                popular: true
            },
            {
                id: 3,
                title: "Queen Bed Package",
                category: "bed",
                description: "Luxury queen size package with modern design and premium materials.",
                image: "img/packages/3.jpg",
                size: "large",
                popular: true
            },
            {
                id: 8,
                title: "Wardrobe Starter Package",
                category: "wardrobe",
                description: "Complete wardrobe solution with multiple storage options and installation.",
                image: "img/product2.jpg",
                size: "medium",
                popular: false
            },
            {
                id: 9,
                title: "Sliding Wardrobe Package",
                category: "wardrobe",
                description: "Space-saving sliding wardrobe package with custom configuration options.",
                image: "img/packages/35.jpg",
                size: "medium",
                popular: true
            },
            {
                id: 10,
                title: "Walk-in Wardrobe Package",
                category: "wardrobe",
                description: "Premium walk-in wardrobe package with lighting and full customization.",
                image: "img/category/c8.jpg",
                size: "large",
                popular: false
            },
            {
                id: 16,
                title: "Kitchen Cabinet Complete Package",
                category: "kitchen_cabinet",
                description: "End-to-end kitchen cabinet solution with countertops and hardware.",
                image: "img/packages/12.jpg",
                size: "large",
                popular: true
            },
            {
                id: 17,
                title: "Kitchen Cabinet Standard Package",
                category: "kitchen_cabinet",
                description: "Affordable kitchen cabinet package with quality materials.",
                image: "img/packages/18.jpg",
                size: "medium",
                popular: false
            },
            {
                id: 18,
                title: "Kitchen Cabinet Basic Package",
                category: "kitchen_cabinet",
                description: "Essential kitchen cabinet package for budget-conscious homeowners.",
                image: "img/packages/4.jpg",
                size: "small",
                popular: false
            },
            {
                id: 23,
                title: "Dining Set Complete Package",
                category: "table_chairs",
                description: "Full dining set package with table and matching chairs.",
                image: "img/packages/10.jpg",
                size: "medium",
                popular: true
            },
            {
                id: 24,
                title: "Dining Set Premium Package",
                category: "table_chairs",
                description: "Luxury dining set package with extendable table and upholstered chairs.",
                image: "img/packages/28.jpg",
                size: "large",
                popular: false
            },
            {
                id: 25,
                title: "Dining Set Family Package",
                category: "table_chairs",
                description: "Spacious dining set package perfect for family gatherings.",
                image: "img/i1.jpg",
                size: "large",
                popular: true
            },
            {
                id: 28,
                title: "Living Room L-Shaped Package",
                category: "sala_set",
                description: "Complete L-shaped living room furniture package.",
                image: "img/packages/26.jpg",
                size: "large",
                popular: true
            },
            {
                id: 29,
                title: "Living Room Sectional Package",
                category: "sala_set",
                description: "Modular sectional package for flexible living room arrangements.",
                image: "img/packages/44.jpg",
                size: "large",
                popular: false
            },
            {
                id: 30,
                title: "Living Room Classic Package",
                category: "sala_set",
                description: "Traditional living room package with sofa and accent chairs.",
                image: "img/category/c15.jpg",
                size: "medium",
                popular: true
            },
            {
                id: 32,
                title: "Door Installation Package",
                category: "door",
                description: "Complete door package including hardware and professional installation.",
                image: "img/door.jpg",
                size: "medium",
                popular: false
            },
            {
                id: 33,
                title: "French Door Package",
                category: "door",
                description: "Elegant French door package with glass panels and full installation.",
                image: "img/frenchDoor.jpg",
                size: "large",
                popular: true
            },
            {
                id: 34,
                title: "Sliding Door Package",
                category: "door",
                description: "Space-saving sliding door package with track system.",
                image: "img/slideDoor.jpg",
                size: "medium",
                popular: false
            },
            {
                id: 35,
                title: "Herringbone Flooring Package",
                category: "parquet",
                description: "Premium herringbone pattern flooring package with underlay and installation.",
                image: "img/floor.jpg",
                size: "large",
                popular: true
            },
            {
                id: 36,
                title: "Solid Wood Flooring Package",
                category: "parquet",
                description: "Classic solid wood flooring package for timeless elegance.",
                image: "img/woodFloor.jpg",
                size: "large",
                popular: false
            },
            {
                id: 37,
                title: "Chevron Flooring Package",
                category: "parquet",
                description: "Modern chevron pattern flooring package with complete installation.",
                image: "img/chevFloor.jpg",
                size: "large",
                popular: true
            },
            {
                id: 42,
                title: "Window Grill Security Package",
                category: "window_grill",
                description: "Complete window security package with decorative grills.",
                image: "img/category/c17.jpg",
                size: "medium",
                popular: false
            },
            {
                id: 43,
                title: "Window Grill Elegance Package",
                category: "window_grill",
                description: "Decorative window grill package combining security and style.",
                image: "img/category/c18.jpg",
                size: "medium",
                popular: true
            },
            {
                id: 44,
                title: "Window Grill Diamond Package",
                category: "window_grill",
                description: "Diamond pattern window grill package for enhanced security.",
                image: "img/window.jpg",
                size: "medium",
                popular: false
            },
            {
                id: 48,
                title: "Stainless Steel Gate Package",
                category: "gate",
                description: "Premium stainless steel gate package with automation options.",
                image: "img/i6.jpg",
                size: "large",
                popular: true
            },
            {
                id: 49,
                title: "Sliding Gate Package",
                category: "gate",
                description: "Complete sliding gate package for residential security.",
                image: "img/packages/13.jpg",
                size: "large",
                popular: false
            },
            {
                id: 50,
                title: "Driveway Gate Package",
                category: "gate",
                description: "Driveway security gate package with optional automation.",
                image: "img/gate.jpg",
                size: "large",
                popular: true
            },
            {
                id: 57,
                title: "Stainless Steel Railing Package",
                category: "railings",
                description: "Modern stainless steel railing package for stairs or balcony.",
                image: "img/railingsS.jpg",
                size: "medium",
                popular: true
            },
            {
                id: 58,
                title: "Glass Railing Package",
                category: "railings",
                description: "Sleek glass railing package for contemporary spaces.",
                image: "img/glassS.jpg",
                size: "medium",
                popular: false
            },
            {
                id: 59,
                title: "Metal Railing Package",
                category: "railings",
                description: "Durable metal railing package with various design options.",
                image: "img/steelS.jpg",
                size: "medium",
                popular: false
            },
            {
                id: 63,
                title: "French Window Package",
                category: "window",
                description: "Elegant French window package with installation service.",
                image: "img/frenchW.jpg",
                size: "medium",
                popular: true
            },
            {
                id: 64,
                title: "Sliding Window Package",
                category: "window",
                description: "Space-saving sliding window package with screens.",
                image: "img/slideW.jpg",
                size: "medium",
                popular: false
            },
            {
                id: 65,
                title: "Casement Window Package",
                category: "window",
                description: "Ventilation-friendly casement window package.",
                image: "img/cW.jpg",
                size: "medium",
                popular: false
            }
        ];

        // DOM Elements
        const ProductsContainer = document.getElementById('Products-container');
        const searchInput = document.getElementById('search-input');
        const searchButton = document.getElementById('search-button');
        const categoryFilter = document.getElementById('category-filter');
        const sizeFilter = document.getElementById('size-filter');
        const sortFilter = document.getElementById('sort-filter');
        const modal = document.getElementById('Product-modal');
        const ProductDetail = document.getElementById('Product-detail');
        const closeModal = document.getElementById('close-modal');

        document.addEventListener("DOMContentLoaded", function () {
            const params = new URLSearchParams(window.location.search);
            const target = params.get("category");
            if (target) {
                const section = document.getElementById(target);
                if (section) {
                    section.scrollIntoView({ behavior: "smooth" });
                }
            }
        });

        // Event Listeners
        searchButton.addEventListener('click', filterProducts);
        searchInput.addEventListener('keyup', function(event) {
            if (event.key === 'Enter') {
                filterProducts();
            }
        });
        categoryFilter.addEventListener('change', filterProducts);
        sizeFilter.addEventListener('change', filterProducts);
        sortFilter.addEventListener('change', filterProducts);
        closeModal.addEventListener('click', function() {
            modal.style.display = 'none';
        });
        window.addEventListener('click', function(event) {
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        });

        // Display Products
        function displayProducts(ProductsToDisplay) {
            ProductsContainer.innerHTML = '';
            
            if (ProductsToDisplay.length === 0) {
                ProductsContainer.innerHTML = '<p>No Products found. Please try a different search or filter.</p>';
                return;
            }
            
            ProductsToDisplay.forEach(Product => {
                const ProductCard = document.createElement('div');
                ProductCard.className = 'Product-card';
                ProductCard.dataset.ProductId = Product.id;
                ProductCard.addEventListener('click', function() {
                    showProductDetail(Product.id);
                });
                
                ProductCard.innerHTML = `
                    <div class="Product-image">
                        <img src="${Product.image}" alt="${Product.title}">
                    </div>
                    <div class="Product-info">
                        <h3 class="Product-title">${Product.title}</h3>
                        <p class="Product-description">${Product.description}</p>
                    </div>
                `;
                
                ProductsContainer.appendChild(ProductCard);
            });
        }

        document.addEventListener("DOMContentLoaded", function () {
            const params = new URLSearchParams(window.location.search);
            const targetCategory = params.get("category");
            
            if (targetCategory) {
                // Set the category filter dropdown to the target category
                categoryFilter.value = targetCategory;
                
                // Filter products immediately
                filterProducts();
                
                // Optionally scroll to the products section
                const productsSection = document.getElementById('Products-container');
                if (productsSection) {
                    productsSection.scrollIntoView({ behavior: 'smooth' });
                }
            }
        });

        function filterProducts() {
            const searchTerm = searchInput.value.toLowerCase();
            const category = categoryFilter.value;
            const size = sizeFilter.value;
            const sortBy = sortFilter.value;
            
            let filteredProducts = Products.filter(Product => {
                const matchesSearch = Product.title.toLowerCase().includes(searchTerm) || 
                                    Product.description.toLowerCase().includes(searchTerm);
                const matchesCategory = category === 'all' || Product.category === category;
                const matchesSize = size === 'all' || Product.size === size;
                
                return matchesSearch && matchesCategory && matchesSize;
            });
            
            // Sort Products
            switch (sortBy) {
                case 'popular':
                    filteredProducts.sort((a, b) => b.popular - a.popular);
                    break;
                case 'name':
                    filteredProducts.sort((a, b) => a.title.localeCompare(b.title));
                    break;
            }
            
            displayProducts(filteredProducts);
        }

        // Function to send the order to the server
        function sendOrderToServer(order) {
            console.log("Sending order:", JSON.stringify(order)); // Debug log
            fetch('save_order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(order)
            })
            .then(response => {
                console.log("Response status:", response.status); // Debug log
                if (!response.ok) {
                    throw new Error('Network response was not ok: ' + response.statusText);
                }
                return response.json();
            })
            .then(data => {
                console.log("Response data:", data); // Debug log
                if (data.success) {
                    alert('Your order has been sent! Order reference: ' + data.orderReference);
                    modal.style.display = 'none';
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error sending order:', error);
                alert('There was an error sending your order. Please try again or contact us directly.');
            });
        }

        // Show Product detail
        function showProductDetail(ProductId) {
            const Product = Products.find(p => p.id === ProductId);
            if (!Product) return;
            
            let optionsHTML = '';
            
            // Different options based on Product type
            if (['bed', 'wardrobe', 'kitchen_cabinet', 'table_chairs', 'sala_set', 'door', 'parquet', 'window', 'window_grill', 'gate', 'railings'].includes(Product.category)) {
                optionsHTML = `
                    <div class="options-section">
                    <h3>Customize Your Order</h3>
                    
                    <div class="option-group">
                        <label for="ord-pay-method">Payment Method</label>
                        <select id="ord-pay-method">
                            <option value="Cash">Cash</option>
                            <option value="Credit Card">Credit Card</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                        </select>
                    </div>

                    <div class="option-group">
                        <label for="ord-notes">Special Instructions (Optional)</label>
                        <textarea id="ord-notes" rows="3" placeholder="Any special requests or measurements..."></textarea>
                    </div>
                </div>
            `;
            }
            
            const appointmentHTML = `
                <div class="appointment-section">
                    <h3>Schedule for Appointment</h3>
                    <p>Schedule a free consultation and let’s talk about how we can make your space truly yours.</p>
                    
                    <div class="date-picker">
                        <label for="appointment-date">Appointment Date</label>
                        <input type="date" id="appointment-date" min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <label>Available Time Slots</label>
                    <div class="time-slots" id="time-slots">
                        <div class="time-slot">9:00 AM</div>
                        <div class="time-slot">10:00 AM</div>
                        <div class="time-slot">11:00 AM</div>
                        <div class="time-slot">12:00 PM</div>
                        <div class="time-slot">1:00 PM</div>
                        <div class="time-slot">2:00 PM</div>
                        <div class="time-slot">3:00 PM</div>
                        <div class="time-slot">4:00 PM</div>
                        <div class="time-slot">5:00 PM</div>
                    </div>

                    <div class="form-group">
                        <label for="appointment-desc">Appointment Description</label>
                        <textarea id="appointment-desc" rows="3" placeholder="Describe the purpose of the appointment..."></textarea>
                    </div>
                </div>
            `;
            
            // Combine all HTML sections
            ProductDetail.innerHTML = `
                <div class="detail-header">
                    <div class="detail-image">
                        <img src="${Product.image}" alt="${Product.title}">
                    </div>
                    <div class="detail-info">
                        <h2>${Product.title}</h2>
                        <p>${Product.description}</p>
                    </div>
                </div>
                
                ${optionsHTML}
                ${appointmentHTML}
                
                <button class="cta-button" id="send-order-btn">Send Order</button>
            `;
            
            // Show modal
            modal.style.display = 'block';
            // Add event listeners for time slots
            const timeSlots = document.querySelectorAll('.time-slot');
            timeSlots.forEach(slot => {
                slot.addEventListener('click', function() {
                    timeSlots.forEach(s => s.classList.remove('selected'));
                    this.classList.add('selected');
                });
            });
            
            // Send Order button
            const sendOrderBtn = document.getElementById('send-order-btn');
            sendOrderBtn.addEventListener('click', function() {
                // Collect order details
                const appointmentDate = document.getElementById('appointment-date').value;
                const selectedTimeSlot = document.querySelector('.time-slot.selected');
                const appointmentTime = selectedTimeSlot ? selectedTimeSlot.textContent : 'Not selected';
                const appointmentDesc = document.getElementById('appointment-desc').value;
                
                if (!appointmentDate) {
                    alert('Please select an appointment date.');
                    return;
                }
                
                if (!selectedTimeSlot) {
                    alert('Please select an appointment time slot.');
                    return;
                }
                
                // Use logged-in user info if available, otherwise use form input
                let customerInfo = {
                    name: "<?php echo isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : 'Guest'; ?>",
                    email: "<?php echo isset($_SESSION['user_email']) ? htmlspecialchars($_SESSION['user_email']) : 'guest@example.com'; ?>",
                    phone: "<?php echo isset($_SESSION['user_phone']) ? htmlspecialchars($_SESSION['user_phone']) : ''; ?>"
                };

                // Create order object
                const order = {
                    product: Product.title,
                    customerInfo: customerInfo,
                    appointmentInfo: {
                        date: appointmentDate,
                        time: appointmentTime,
                        app_desc: appointmentDesc
                    },
                    ord_pay_method: document.getElementById('ord-pay-method') ? document.getElementById('ord-pay-method').value : 'Pending',
                    ord_notes: document.getElementById('ord-notes') ? document.getElementById('ord-notes').value : '',
                    timestamp: new Date().toISOString()
                };
                
                // Send order to server
                sendOrderToServer(order);
            });
        }

        // Initial display of Products
        displayProducts(Products);
        // Toggle clear button visibility and clear input functionality
        const clearBtn = document.getElementById('clear-search');
        searchInput.addEventListener('input', () => {
            clearBtn.style.display = searchInput.value ? 'block' : 'none';
        });
        clearBtn.addEventListener('click', () => {
            searchInput.value = '';
            clearBtn.style.display = 'none';
            searchInput.focus();
            filterProducts();
        });

    </script>

    <!-- loader -->
    <div id="ftco-loader" class="show fullscreen"><svg class="circular" width="48px" height="48px"><circle class="path-bg" cx="24" cy="24" r="22" fill="none" stroke-width="4" stroke="#eeeeee"/><circle class="path" cx="24" cy="24" r="22" fill="none" stroke-width="4" stroke-miterlimit="10" stroke="#F96D00"/></svg></div>

    <script src="js/jquery.min.js"></script>
    <script src="js/jquery-migrate-3.0.1.min.js"></script>
    <script src="js/popper.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script src="js/jquery.easing.1.3.js"></script>
    <script src="js/jquery.waypoints.min.js"></script>
    <script src="js/jquery.stellar.min.js"></script>
    <script src="js/owl.carousel.min.js"></script>
    <script src="js/jquery.magnific-popup.min.js"></script>
    <script src="js/jquery.animateNumber.min.js"></script>
    <script src="js/bootstrap-datepicker.js"></script>
    <script src="js/scrollax.min.js"></script>
    <script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyCjCGmQ0Uq4exrzdcL6rvxywDDOvfAu6eE"></script>
    <script src="js/gmaps.min.js"></script>
    <script src="js/main.js"></script>
</body>
</html>