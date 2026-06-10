// ── Admin sidebar toggle for mobile
var sidebarToggle = document.getElementById('sidebarToggle');
if(sidebarToggle) {
    sidebarToggle.addEventListener('click', function() {
        document.querySelector('.admin-sidebar').classList.toggle('show');
    });
}

// ── Auto scroll to bottom of chat messages
var chatMessages = document.getElementById('chatMessages');
if(chatMessages) {
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

// ── Auto hide alerts after 5 seconds
var alerts = document.querySelectorAll('.alert');
alerts.forEach(function(alert) {
    setTimeout(function() {
        alert.style.transition = 'opacity 0.8s ease';
        alert.style.opacity = '0';
        setTimeout(function() {
            alert.style.display = 'none';
        }, 800);
    }, 5000);
});

// ── Email format validation helper
function isValidEmail(email) {
    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

// ── Phone format validation helper
function isValidPhone(phone) {
    var phoneRegex = /^[0-9]{10}$/;
    return phoneRegex.test(phone.replace(/\s/g, ''));
}

// ── Show error helper
function showError(input, message) {
    input.style.borderColor = '#C0392B';
    var existing = input.parentNode.querySelector('.field-error');
    if(existing) existing.remove();
    var error = document.createElement('small');
    error.className = 'field-error text-danger';
    error.innerHTML = message;
    input.parentNode.appendChild(error);
}

// ── Clear error helper
function clearError(input) {
    input.style.borderColor = '';
    var existing = input.parentNode.querySelector('.field-error');
    if(existing) existing.remove();
}

// ── Register form validation
var registerForm = document.getElementById('registerForm');
if(registerForm) {
    var fullNameInput = registerForm.querySelector('input[name="full_name"]');
    var emailInput = registerForm.querySelector('input[name="email"]');
    var phoneInput = registerForm.querySelector('input[name="phone"]');
    var passwordInput = registerForm.querySelector('input[name="password"]');
    var confirmInput = registerForm.querySelector('input[name="confirm_password"]');

    if(emailInput) {
        emailInput.addEventListener('blur', function() {
            if(this.value && !isValidEmail(this.value)) {
                showError(this, 'Please enter a valid email address (must contain @)');
            } else {
                clearError(this);
            }
        });
    }

    if(phoneInput) {
        phoneInput.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9\s]/g, '');
        });

        phoneInput.addEventListener('blur', function() {
            if(this.value && !isValidPhone(this.value)) {
                showError(this, 'Please enter a valid 10 digit phone number');
            } else {
                clearError(this);
            }
        });
    }

    if(passwordInput) {
        var strengthBar = document.createElement('div');
        strengthBar.className = 'mt-1';
        strengthBar.innerHTML = '<div id="passwordStrength" style="height:4px;border-radius:2px;transition:all 0.3s;width:0%;"></div><small id="strengthText" class="text-muted"></small>';
        passwordInput.parentNode.parentNode.appendChild(strengthBar);

        passwordInput.addEventListener('input', function() {
            var val = this.value;
            var strength = 0;
            var bar = document.getElementById('passwordStrength');
            var text = document.getElementById('strengthText');

            if(val.length >= 6) strength++;
            if(val.length >= 10) strength++;
            if(/[A-Z]/.test(val)) strength++;
            if(/[0-9]/.test(val)) strength++;
            if(/[^A-Za-z0-9]/.test(val)) strength++;

            if(strength <= 1) {
                bar.style.width = '25%';
                bar.style.background = '#e74c3c';
                text.innerHTML = 'Weak password';
                text.className = 'text-danger';
            } else if(strength <= 3) {
                bar.style.width = '60%';
                bar.style.background = '#F4A620';
                text.innerHTML = 'Medium password';
                text.className = 'text-warning';
            } else {
                bar.style.width = '100%';
                bar.style.background = '#27ae60';
                text.innerHTML = 'Strong password';
                text.className = 'text-success';
            }
        });
    }

    if(confirmInput) {
        confirmInput.addEventListener('input', function() {
            if(this.value && this.value !== passwordInput.value) {
                showError(this, 'Passwords do not match');
            } else {
                clearError(this);
            }
        });
    }

    registerForm.addEventListener('submit', function(e) {
        var valid = true;

        if(!fullNameInput.value.trim()) {
            showError(fullNameInput, 'Full name is required');
            valid = false;
        }

        if(!emailInput.value.trim()) {
            showError(emailInput, 'Email is required');
            valid = false;
        } else if(!isValidEmail(emailInput.value)) {
            showError(emailInput, 'Please enter a valid email address (must contain @)');
            valid = false;
        }

        if(!phoneInput.value.trim()) {
            showError(phoneInput, 'Phone number is required');
            valid = false;
        } else if(!isValidPhone(phoneInput.value)) {
            showError(phoneInput, 'Please enter a valid 10 digit phone number');
            valid = false;
        }

        if(!passwordInput.value) {
            showError(passwordInput, 'Password is required');
            valid = false;
        } else if(passwordInput.value.length < 6) {
            showError(passwordInput, 'Password must be at least 6 characters');
            valid = false;
        }

        if(!confirmInput.value) {
            showError(confirmInput, 'Please confirm your password');
            valid = false;
        } else if(confirmInput.value !== passwordInput.value) {
            showError(confirmInput, 'Passwords do not match');
            valid = false;
        }

        if(!valid) e.preventDefault();
    });
}

// ── Login form validation
var loginForm = document.getElementById('loginForm');
if(loginForm) {
    var loginEmail = loginForm.querySelector('input[name="email"]');
    var loginPassword = loginForm.querySelector('input[name="password"]');

    if(loginEmail) {
        loginEmail.addEventListener('blur', function() {
            if(this.value && !isValidEmail(this.value)) {
                showError(this, 'Please enter a valid email address');
            } else {
                clearError(this);
            }
        });
    }

    loginForm.addEventListener('submit', function(e) {
        var valid = true;

        if(!loginEmail.value.trim()) {
            showError(loginEmail, 'Email is required');
            valid = false;
        } else if(!isValidEmail(loginEmail.value)) {
            showError(loginEmail, 'Please enter a valid email address');
            valid = false;
        }

        if(!loginPassword.value) {
            showError(loginPassword, 'Password is required');
            valid = false;
        }

        if(!valid) e.preventDefault();
    });
}

// ── Post/Edit listing form validation
var listingForm = document.getElementById('listingForm');
if(listingForm) {
    var titleInput = listingForm.querySelector('input[name="title"]');
    var priceInput = listingForm.querySelector('input[name="price"]');
    var categoryInput = listingForm.querySelector('select[name="category_id"]');
    var conditionInput = listingForm.querySelector('select[name="item_condition"]');
    var locationInput = listingForm.querySelector('input[name="location"]');
    var descInput = listingForm.querySelector('textarea[name="description"]');

    if(priceInput) {
        priceInput.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9.]/g, '');
        });

        priceInput.addEventListener('blur', function() {
            if(this.value && parseFloat(this.value) <= 0) {
                showError(this, 'Price must be greater than 0');
            } else {
                clearError(this);
            }
        });
    }

    listingForm.addEventListener('submit', function(e) {
        var valid = true;

        if(!titleInput.value.trim()) {
            showError(titleInput, 'Title is required');
            valid = false;
        }

        if(!categoryInput.value) {
            showError(categoryInput, 'Please select a category');
            valid = false;
        }

        if(!conditionInput.value) {
            showError(conditionInput, 'Please select a condition');
            valid = false;
        }

        if(!locationInput.value.trim()) {
            showError(locationInput, 'Location is required');
            valid = false;
        }

        if(!descInput.value.trim()) {
            showError(descInput, 'Description is required');
            valid = false;
        }

        if(!priceInput.value || parseFloat(priceInput.value) <= 0) {
            showError(priceInput, 'Please enter a valid price greater than 0');
            valid = false;
        }

        if(!valid) e.preventDefault();
    });
}

// ── Character counter for description textarea
var descriptionField = document.querySelector('textarea[name="description"]');
if(descriptionField) {
    var maxChars = 500;

    var counter = document.createElement('small');
    counter.className = 'text-muted';
    counter.innerHTML = '0 / ' + maxChars + ' characters';
    descriptionField.parentNode.appendChild(counter);

    descriptionField.addEventListener('input', function() {
        if(this.value.length > maxChars) {
            this.value = this.value.substring(0, maxChars);
        }

        var length = this.value.length;
        counter.innerHTML = length + ' / ' + maxChars + ' characters';

        if(length >= maxChars) {
            counter.className = 'text-danger';
        } else if(length > 450) {
            counter.className = 'text-warning';
        } else {
            counter.className = 'text-muted';
        }
    });
}

// ── Image preview before uploading + validation
var imageInput = document.querySelector('input[type="file"][name="image"]');
if(imageInput) {
    var preview = document.createElement('img');
    preview.id = 'imagePreview';
    preview.style.cssText = 'display:none;max-width:100%;max-height:200px;margin-top:10px;border-radius:8px;object-fit:contain;border:2px solid #e0e0e0;';
    imageInput.parentNode.appendChild(preview);

    imageInput.addEventListener('change', function() {
        var file = this.files[0];

        if(file) {
            var allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
            var maxSize = 2 * 1024 * 1024;

            if(!allowedTypes.includes(file.type)) {
                alert('Please upload a JPG, PNG, or WEBP image.');
                this.value = '';
                preview.style.display = 'none';
                return;
            }

            if(file.size > maxSize) {
                alert('Image must be smaller than 2MB.');
                this.value = '';
                preview.style.display = 'none';
                return;
            }

            var reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            };
            reader.readAsDataURL(file);
        }
    });
}

// ── Payment option active state
var paymentOptions = document.querySelectorAll('.payment-option');
paymentOptions.forEach(function(option) {
    option.addEventListener('click', function() {
        paymentOptions.forEach(function(opt) {
            opt.classList.remove('active-payment');
        });

        this.classList.add('active-payment');

        var radio = this.querySelector('input[type="radio"]');
        if(radio) {
            radio.checked = true;
        }
    });
});

// ── Fade in on scroll
var fadeElements = document.querySelectorAll('.listing-card, .feature-card, .auth-card, .user-card, .review-card, .stat-card');
fadeElements.forEach(function(el) {
    el.style.opacity = '0';
    el.style.transform = 'translateY(20px)';
    el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
});

function checkFade() {
    fadeElements.forEach(function(el) {
        var rect = el.getBoundingClientRect();
        if(rect.top < window.innerHeight - 50) {
            el.style.opacity = '1';
            el.style.transform = 'translateY(0)';
        }
    });
}

window.addEventListener('scroll', checkFade);
checkFade();

// ── Back to top button
var backToTop = document.createElement('button');
backToTop.innerHTML = '<i class="fas fa-arrow-up"></i>';
backToTop.id = 'backToTop';
backToTop.style.cssText = 'position:fixed;bottom:30px;right:30px;width:45px;height:45px;background:#C0392B;color:white;border:none;border-radius:50%;cursor:pointer;display:none;z-index:9999;box-shadow:0 4px 15px rgba(192,57,43,0.4);transition:all 0.3s;font-size:16px;';
document.body.appendChild(backToTop);

window.addEventListener('scroll', function() {
    backToTop.style.display = window.scrollY > 300 ? 'block' : 'none';
});

backToTop.addEventListener('click', function() {
    window.scrollTo({ top: 0, behavior: 'smooth' });
});

backToTop.addEventListener('mouseover', function() {
    this.style.background = '#F4A620';
    this.style.transform = 'translateY(-3px)';
});

backToTop.addEventListener('mouseout', function() {
    this.style.background = '#C0392B';
    this.style.transform = 'translateY(0)';
});

// ── Active nav link highlight
var currentPage = window.location.pathname.split('/').pop();
var navLinks = document.querySelectorAll('.navbar .nav-link');
navLinks.forEach(function(link) {
    var href = link.getAttribute('href');
    if(href && href.includes(currentPage) && currentPage !== '') {
        link.style.color = '#F4A620';
        link.style.fontWeight = '600';
    }
});

// ── Smooth scroll for anchor links
document.querySelectorAll('a[href^="#"]').forEach(function(anchor) {
    anchor.addEventListener('click', function(e) {
        var target = document.querySelector(this.getAttribute('href'));

        if(target) {
            e.preventDefault();
            target.scrollIntoView({ behavior: 'smooth' });
        }
    });
});

// ── Click listing images to enlarge
document.querySelectorAll('.card-img-top').forEach(function(img) {
    img.style.cursor = 'pointer';

    img.addEventListener('click', function() {
        window.open(this.src, '_blank');
    });
});

// ── Auto expanding textareas
document.querySelectorAll('textarea').forEach(function(textarea) {
    textarea.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = this.scrollHeight + 'px';
    });
});

// ── Prevent double form submissions
document.querySelectorAll('form').forEach(function(form) {
    form.addEventListener('submit', function() {
        var submitBtn = form.querySelector('button[type="submit"]');

        if(submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        }
    });
});

// ── Button ripple click effect
document.querySelectorAll('.btn').forEach(function(button) {

    button.addEventListener('click', function(e) {

        var ripple = document.createElement('span');
        ripple.className = 'ripple-effect';

        var rect = button.getBoundingClientRect();

        ripple.style.left = (e.clientX - rect.left) + 'px';
        ripple.style.top = (e.clientY - rect.top) + 'px';

        button.appendChild(ripple);

        setTimeout(function() {
            ripple.remove();
        }, 600);

    });

});