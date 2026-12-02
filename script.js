// M Nas Solutions - Modern Client Script, Form Handler & AI Voice Assistant
document.addEventListener('DOMContentLoaded', () => {
    // =========================================================================
    // 1. Service Worker Registration
    // =========================================================================
    if ('serviceWorker' in navigator && window.location.protocol.startsWith('http')) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('./sw.js')
                .then(reg => {
                    console.log('M Nas PWA ServiceWorker active with scope:', reg.scope);
                })
                .catch(err => {
                    console.warn('ServiceWorker registration skipped:', err);
                });
        });
    }

    // =========================================================================
    // 2. Theme Toggle Logic
    // =========================================================================
    const themeToggleBtn = document.getElementById('theme-toggle');
    const body = document.body;

    function applyTheme(theme) {
        const icon = themeToggleBtn ? themeToggleBtn.querySelector('i') : null;
        if (theme === 'dark') {
            body.classList.add('dark-mode');
            if (icon) {
                icon.classList.remove('fa-moon');
                icon.classList.add('fa-sun');
            }
        } else {
            body.classList.remove('dark-mode');
            if (icon) {
                icon.classList.remove('fa-sun');
                icon.classList.add('fa-moon');
            }
        }
    }

    const savedTheme = localStorage.getItem('theme');
    if (savedTheme) {
        applyTheme(savedTheme);
    } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
        applyTheme('dark');
    }

    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', () => {
            const isDark = body.classList.contains('dark-mode');
            const newTheme = isDark ? 'light' : 'dark';
            applyTheme(newTheme);
            localStorage.setItem('theme', newTheme);
        });
    }

    // =========================================================================
    // 3. Mobile Navigation Drawer & Backdrop
    // =========================================================================
    const mobileMenuBtn = document.getElementById('mobile-menu');
    const navLinks = document.getElementById('nav-links');
    const menuBackdrop = document.getElementById('menu-backdrop');

    function openMobileMenu() {
        if (navLinks) navLinks.classList.add('active');
        if (menuBackdrop) menuBackdrop.classList.add('active');
        body.classList.add('menu-open');
        if (mobileMenuBtn) {
            const icon = mobileMenuBtn.querySelector('i');
            if (icon) {
                icon.classList.remove('fa-bars');
                icon.classList.add('fa-times');
            }
        }
    }

    function closeMobileMenu() {
        if (navLinks) navLinks.classList.remove('active');
        if (menuBackdrop) menuBackdrop.classList.remove('active');
        body.classList.remove('menu-open');
        if (mobileMenuBtn) {
            const icon = mobileMenuBtn.querySelector('i');
            if (icon) {
                icon.classList.remove('fa-times');
                icon.classList.add('fa-bars');
            }
        }
    }

    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            if (navLinks && navLinks.classList.contains('active')) {
                closeMobileMenu();
            } else {
                openMobileMenu();
            }
        });
    }

    if (menuBackdrop) {
        menuBackdrop.addEventListener('click', closeMobileMenu);
    }

    // Close on Escape
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && navLinks && navLinks.classList.contains('active')) {
            closeMobileMenu();
        }
    });

    // Close menu when clicking nav links
    if (navLinks) {
        navLinks.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 992) {
                    closeMobileMenu();
                }
            });
        });
    }

    // =========================================================================
    // 4. Back to Top Button
    // =========================================================================
    const backToTopBtn = document.getElementById('back-to-top');
    if (backToTopBtn) {
        window.addEventListener('scroll', () => {
            if (window.scrollY > 350) {
                backToTopBtn.classList.add('show');
            } else {
                backToTopBtn.classList.remove('show');
            }
        });

        backToTopBtn.addEventListener('click', () => {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    }

    // =========================================================================
    // 5. Constrain Date Picker to Today & Future
    // =========================================================================
    const dateInput = document.getElementById('date');
    if (dateInput) {
        const today = new Date().toISOString().split('T')[0];
        dateInput.setAttribute('min', today);
        if (!dateInput.value) {
            dateInput.value = today;
        }
    }

    // =========================================================================
    // 6. Toast Notification Helper
    // =========================================================================
    window.showToast = function (title, message, type = 'success') {
        let toastContainer = document.getElementById('toast-container');
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.id = 'toast-container';
            toastContainer.className = 'toast-container';
            document.body.appendChild(toastContainer);
        }

        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        const iconClass = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';

        toast.innerHTML = `
            <i class="fas ${iconClass}"></i>
            <div class="toast-content">
                <div class="toast-title">${title}</div>
                <div class="toast-desc">${message}</div>
            </div>
        `;

        toastContainer.appendChild(toast);

        setTimeout(() => {
            toast.style.transition = 'opacity 0.35s ease, transform 0.35s ease';
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(20px)';
            setTimeout(() => toast.remove(), 350);
        }, 5000);
    };

    // =========================================================================
    // 7. Booking Form Handler (Safe: NEVER triggers file download!)
    // =========================================================================
    const bookingForm = document.getElementById('bookingForm');
    const bookingSubmitBtn = document.getElementById('bookingSubmitBtn');

    if (bookingForm) {
        bookingForm.addEventListener('submit', (e) => {
            e.preventDefault();

            const formData = new FormData(bookingForm);
            formData.append('ajax', '1');

            const name = formData.get('name') || '';
            const service = formData.get('service') || '';
            const date = formData.get('booking_date') || '';

            const originalBtnText = bookingSubmitBtn ? bookingSubmitBtn.innerHTML : 'Confirm Booking';
            if (bookingSubmitBtn) {
                bookingSubmitBtn.disabled = true;
                bookingSubmitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing Booking...';
            }

            // Only attempt fetch if running over HTTP/HTTPS
            if (window.location.protocol.startsWith('http')) {
                fetch('/api/bookings', {
                    method: 'POST',
                    body: JSON.stringify(Object.fromEntries(formData.entries())),
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            showToast('Booking Successful!', data.message, 'success');
                            bookingForm.reset();
                            if (dateInput) dateInput.value = new Date().toISOString().split('T')[0];
                        } else {
                            showToast('Booking Notice', data.message || 'Could not complete booking.', 'error');
                        }
                    })
                    .catch(() => {
                        showToast('Booking Failed', 'Your booking could not reach the server. Please check your connection and try again.', 'error');
                    })
                    .finally(() => {
                        if (bookingSubmitBtn) {
                            bookingSubmitBtn.disabled = false;
                            bookingSubmitBtn.innerHTML = originalBtnText;
                        }
                    });
            } else {
                // Local file:// protocol fallback
                setTimeout(() => {
                    saveBookingLocally(formData, name, service, date);
                    if (bookingSubmitBtn) {
                        bookingSubmitBtn.disabled = false;
                        bookingSubmitBtn.innerHTML = originalBtnText;
                    }
                }, 400);
            }
        });
    }

    function saveBookingLocally(formData, name, service, date) {
        try {
            const list = JSON.parse(localStorage.getItem('mnas_bookings') || '[]');
            list.push({
                name: name,
                email: formData.get('email'),
                phone: formData.get('phone'),
                service: service,
                date: date,
                time: formData.get('booking_time'),
                created_at: new Date().toISOString()
            });
            localStorage.setItem('mnas_bookings', JSON.stringify(list));
        } catch (e) { }
        showToast('Booking Confirmed!', `Thank you, ${name}! Your session for ${service} has been scheduled. Our team will contact you shortly.`, 'success');
        if (bookingForm) bookingForm.reset();
        if (dateInput) dateInput.value = new Date().toISOString().split('T')[0];
    }

    // =========================================================================
    // 8. Contact Form Handler (Safe: NEVER triggers file download!)
    // =========================================================================
    const contactForm = document.getElementById('contactForm');
    const contactSubmitBtn = document.getElementById('contactSubmitBtn');

    if (contactForm) {
        contactForm.addEventListener('submit', (e) => {
            e.preventDefault();

            const formData = new FormData(contactForm);
            formData.append('ajax', '1');
            const name = formData.get('name') || '';

            const originalBtnText = contactSubmitBtn ? contactSubmitBtn.innerHTML : 'Send Message';
            if (contactSubmitBtn) {
                contactSubmitBtn.disabled = true;
                contactSubmitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending Message...';
            }

            if (window.location.protocol.startsWith('http')) {
                fetch('/api/contact', {
                    method: 'POST',
                    body: JSON.stringify(Object.fromEntries(formData.entries())),
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    }
                })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            showToast('Message Sent!', data.message, 'success');
                            contactForm.reset();
                        } else {
                            showToast('Submission Notice', data.message || 'Could not send message.', 'error');
                        }
                    })
                    .catch(() => {
                        showToast('Message Not Sent', 'The server could not save your message. Please try again when your connection is available.', 'error');
                    })
                    .finally(() => {
                        if (contactSubmitBtn) {
                            contactSubmitBtn.disabled = false;
                            contactSubmitBtn.innerHTML = originalBtnText;
                        }
                    });
            } else {
                setTimeout(() => {
                    saveContactLocally(formData, name);
                    if (contactSubmitBtn) {
                        contactSubmitBtn.disabled = false;
                        contactSubmitBtn.innerHTML = originalBtnText;
                    }
                }, 400);
            }
        });
    }

    function saveContactLocally(formData, name) {
        try {
            const list = JSON.parse(localStorage.getItem('mnas_contacts') || '[]');
            list.push({
                name: name,
                email: formData.get('email'),
                subject: formData.get('subject'),
                message: formData.get('message'),
                created_at: new Date().toISOString()
            });
            localStorage.setItem('mnas_contacts', JSON.stringify(list));
        } catch (e) { }
        showToast('Message Delivered!', `Thank you, ${name}! Your inquiry has been received. Our technicians will reply within 24 hours.`, 'success');
        if (contactForm) contactForm.reset();
    }

    // =========================================================================
    // 9. Dynamic Booking Dropdown Population from site_data.json
    // =========================================================================
    const serviceSelect = document.getElementById('service');
    if (serviceSelect) {
        fetch('/api/site-content')
            .then(res => res.json())
            .then(data => {
                if (data && data.content && data.content.booking_services) {
                    const services = Array.isArray(data.services) && data.services.length ? data.services.filter(s => Number(s.in_booking) === 1).map(s => s.name) : data.content.booking_services.split(',').map(s => s.trim()).filter(Boolean);
                    if (services.length > 0) {
                        const currentVal = serviceSelect.value;
                        serviceSelect.innerHTML = '<option value="">Select a service</option>';
                        services.forEach(srv => {
                            const opt = document.createElement('option');
                            opt.value = srv;
                            opt.textContent = srv;
                            if (srv === currentVal) opt.selected = true;
                            serviceSelect.appendChild(opt);
                        });
                    }
                }
            })
            .catch(() => {
                // Existing hardcoded options remain as fallback
            });
    }

    // Reflect admin-managed service records on the public homepage.
    fetch('/api/site-content')
        .then(res => res.json())
        .then(data => {
            const grid = document.getElementById('homeServiceGrid');
            if (!grid || !Array.isArray(data.services) || !data.services.length) return;
            const fragment = document.createDocumentFragment();
            data.services.forEach(service => {
                const card = document.createElement('article');
                card.className = 'card';
                const iconBox = document.createElement('div');
                iconBox.className = 'icon-box';
                const icon = document.createElement('i');
                icon.className = service.icon || 'fas fa-microchip';
                iconBox.appendChild(icon);
                const title = document.createElement('h3');
                title.textContent = service.name || 'Service';
                const description = document.createElement('p');
                description.textContent = service.description || '';
                card.append(iconBox, title, description);
                const features = String(service.features || '').split('|').map(x => x.trim()).filter(Boolean);
                if (features.length) {
                    const list = document.createElement('ul');
                    list.className = 'card-features';
                    features.forEach(feature => {
                        const item = document.createElement('li');
                        const tick = document.createElement('i');
                        tick.className = 'fas fa-check';
                        item.append(tick, document.createTextNode(' ' + feature));
                        list.appendChild(item);
                    });
                    card.appendChild(list);
                }
                fragment.appendChild(card);
            });
            grid.replaceChildren(fragment);
        })
        .catch(() => {});

    // =========================================================================
    // 10. AI ASSISTANT CHATBOT & LIVE VOICE CALL SYSTEM
    // =========================================================================
    const aiLauncherBtn = document.getElementById('aiLauncherBtn');
    const aiChatWindow = document.getElementById('aiChatWindow');
    const aiCloseChatBtn = document.getElementById('aiCloseChatBtn');
    const aiChatInput = document.getElementById('aiChatInput');
    const aiSendBtn = document.getElementById('aiSendBtn');
    const aiChatMessages = document.getElementById('aiChatMessages');
    const aiVoiceDictationBtn = document.getElementById('aiVoiceDictationBtn');
    const aiMuteTtsBtn = document.getElementById('aiMuteTtsBtn');
    const aiStartVoiceCallBtn = document.getElementById('aiStartVoiceCallBtn');

    // Voice Call Modal Elements
    const aiCallModal = document.getElementById('aiCallModal');
    const aiCallEndBtn = document.getElementById('aiCallEndBtn');
    const aiCallMuteMicBtn = document.getElementById('aiCallMuteMicBtn');
    const aiCallSwitchChatBtn = document.getElementById('aiCallSwitchChatBtn');
    const aiCallLiveSpeech = document.getElementById('aiCallLiveSpeech');
    const aiCallStatus = document.getElementById('aiCallStatus');
    const aiCallTimer = document.getElementById('aiCallTimer');
    const aiVisualizer = document.getElementById('aiVisualizer');

    let isTtsEnabled = true;
    let callTimerInterval = null;
    let callSeconds = 0;
    let isCallActive = false;
    let isMicMuted = false;
    let recognition = null;
    let callRecognition = null;

    // Toggle Chat Window
    if (aiLauncherBtn && aiChatWindow) {
        aiLauncherBtn.addEventListener('click', () => {
            aiChatWindow.classList.toggle('open');
            if (aiChatWindow.classList.contains('open') && aiChatInput) {
                setTimeout(() => aiChatInput.focus(), 300);
            }
        });
    }

    if (aiCloseChatBtn && aiChatWindow) {
        aiCloseChatBtn.addEventListener('click', () => {
            aiChatWindow.classList.remove('open');
        });
    }

    // Toggle TTS Audio Mute
    if (aiMuteTtsBtn) {
        aiMuteTtsBtn.addEventListener('click', () => {
            isTtsEnabled = !isTtsEnabled;
            const icon = aiMuteTtsBtn.querySelector('i');
            if (icon) {
                icon.className = isTtsEnabled ? 'fas fa-volume-up' : 'fas fa-volume-mute';
            }
            if (!isTtsEnabled && 'speechSynthesis' in window) {
                window.speechSynthesis.cancel();
            }
        });
    }

    // Speech Synthesis Helper
    function speakText(text, onEndCallback = null) {
        if (!('speechSynthesis' in window) || !isTtsEnabled) {
            if (onEndCallback) onEndCallback();
            return;
        }

        window.speechSynthesis.cancel(); // Cancel any ongoing speech
        const cleanText = text.replace(/<[^>]*>/g, '').replace(/[*_#`]/g, '');
        const utterance = new SpeechSynthesisUtterance(cleanText);
        utterance.rate = 1.0;
        utterance.pitch = 1.0;

        // Try selecting clear English voice
        const voices = window.speechSynthesis.getVoices();
        const engVoice = voices.find(v => v.lang.startsWith('en') && (v.name.includes('Google') || v.name.includes('Natural') || v.name.includes('Samantha')));
        if (engVoice) utterance.voice = engVoice;

        utterance.onend = () => {
            if (onEndCallback) onEndCallback();
        };

        utterance.onerror = () => {
            if (onEndCallback) onEndCallback();
        };

        window.speechSynthesis.speak(utterance);
    }

    // Comprehensive AI Knowledge Base & Reasoning
    function generateAiReply(userText) {
        const query = userText.toLowerCase().trim();

        // 1. Diagnostics & Pricing
        if (query.includes('price') || query.includes('cost') || query.includes('how much') || query.includes('diagnostic') || query.includes('charge')) {
            return "Our initial hardware triage and diagnostics are completely transparent with upfront quotes. We provide same-day diagnostics for electronics, laptops, and motherboards. Repair costs depend on required components (e.g. chip-level solder vs screen replacement). You can schedule a diagnostic session right now via our Booking section!";
        }

        // 2. Electronics Repair & Motherboard Soldering
        if (query.includes('repair') || query.includes('fix') || query.includes('soldering') || query.includes('motherboard') || query.includes('screen') || query.includes('laptop') || query.includes('battery') || query.includes('hardware') || query.includes('board') || query.includes('electronics')) {
            return "We specialize in precision electronics repair! Our certified technicians perform chip-level micro-soldering, BGA reballing, logic board repair, liquid damage restoration, display replacement, and power IC diagnostics for laptops, phones, and consoles.";
        }

        // 3. Network & WiFi
        if (query.includes('network') || query.includes('wifi') || query.includes('router') || query.includes('internet') || query.includes('mesh') || query.includes('firewall') || query.includes('cabling')) {
            return "We provide residential and enterprise networking solutions: high-speed mesh WiFi installations, VLAN configuration, router setup, VPN tunneling, zero dead-zone optimization, and hardware firewall security.";
        }

        // 4. Cloud Migration & Data
        if (query.includes('cloud') || query.includes('workspace') || query.includes('google') || query.includes('microsoft') || query.includes('office 365') || query.includes('aws') || query.includes('azure')) {
            return "We provide seamless cloud migration for business emails, Google Workspace, Microsoft 365, AWS/Azure server setups, and automated off-site disaster backups with zero operational downtime.";
        }

        // 5. Data Recovery
        if (query.includes('data') || query.includes('recovery') || query.includes('recover') || query.includes('corrupted') || query.includes('hard drive') || query.includes('ssd') || query.includes('files')) {
            return "We recover critical lost data from corrupted SSDs, dropped external hard drives, formatted partitions, and RAID systems with strict confidentiality and high success rates.";
        }

        // 6. Location & Address
        if (query.includes('where') || query.includes('location') || query.includes('address') || query.includes('office') || query.includes('kano') || query.includes('workshop')) {
            return "Our primary office and workshop is located at: Na'ibawa, Layin Masallaci Yar'Akwaa NO 366, Kano State, Nigeria. You are always welcome during business hours!";
        }

        // 7. Phone, WhatsApp & Contact
        if (query.includes('phone') || query.includes('contact') || query.includes('whatsapp') || query.includes('call') || query.includes('number') || query.includes('email') || query.includes('reach')) {
            return "You can reach us directly on WhatsApp or Call at 07069036157 (+234 706 903 6157), or email us at mnassolutions007@gmail.com. We are active Mon - Sat from 8:00 AM to 6:00 PM.";
        }

        // 8. Hours
        if (query.includes('hours') || query.includes('open') || query.includes('time') || query.includes('sunday')) {
            return "Our operating hours are Monday through Saturday: 8:00 AM – 6:00 PM. Sundays are reserved for scheduled emergency diagnostics.";
        }

        // 9. Booking an Appointment
        if (query.includes('book') || query.includes('schedule') || query.includes('appointment') || query.includes('session')) {
            // Smoothly scroll to booking section if on index page
            const bookSec = document.getElementById('book');
            if (bookSec) {
                setTimeout(() => bookSec.scrollIntoView({ behavior: 'smooth' }), 500);
                return "I can help with that! I am scrolling you directly to our Booking Form right now. Choose your preferred service, date, and time to secure your appointment.";
            }
            return "To book an appointment, visit our Home page and click 'Book Now', or message us directly on WhatsApp at 07069036157.";
        }

        // 10. Greetings
        if (query.includes('hello') || query.includes('hi') || query.includes('hey') || query.includes('morning') || query.includes('afternoon') || query.includes('evening')) {
            return "Hello there! Welcome to M Nas Solutions. How can I assist you today? You can ask about our diagnostics, repair capabilities, booking an appointment, or start a live voice call with me!";
        }

        // Admin account access is private and is not disclosed by the public assistant.
        if (query.includes('admin') || query.includes('dashboard') || query.includes('portal') || query.includes('login')) {
            return "I can help you with M Nas Solutions services, appointments, products, and customer support. For assistance with any of these, please tell me what you need.";
        }

        // Default conversational answer
        return `Thank you for your question. At M Nas Solutions, we provide certified electronics repair, motherboard micro-soldering, IT consulting, enterprise networking, and cloud services in Kano, Nigeria. Would you like to schedule a service appointment, or speak with an engineer on WhatsApp at 07069036157?`;
    }

    // Add message to chat DOM
    function appendAiMessage(sender, text) {
        if (!aiChatMessages) return;

        const msgDiv = document.createElement('div');
        msgDiv.className = `ai-msg ${sender}`;

        const avatarIcon = sender === 'bot' ? 'fa-robot' : 'fa-user';
        const speakerBtn = sender === 'bot' ? `<button class="ai-speak-btn" title="Listen to response" onclick="speakFromChat(this)"><i class="fas fa-volume-up"></i></button>` : '';

        msgDiv.innerHTML = `
            <div class="ai-msg-avatar"><i class="fas ${avatarIcon}"></i></div>
            <div class="ai-msg-bubble">
                ${text} ${speakerBtn}
            </div>
        `;

        aiChatMessages.appendChild(msgDiv);
        aiChatMessages.scrollTop = aiChatMessages.scrollHeight;

        if (sender === 'bot') {
            speakText(text);
        }
    }

    window.speakFromChat = function (btn) {
        const bubble = btn.parentElement;
        if (bubble) {
            speakText(bubble.textContent);
        }
    };

    // User sends message in text chat
    function handleUserSendMessage() {
        if (!aiChatInput) return;
        const text = aiChatInput.value.trim();
        if (!text) return;

        appendAiMessage('user', text);
        aiChatInput.value = '';

        // Show typing indicator
        setTimeout(() => {
            const reply = generateAiReply(text);
            appendAiMessage('bot', reply);
        }, 400);
    }

    if (aiSendBtn) {
        aiSendBtn.addEventListener('click', handleUserSendMessage);
    }

    if (aiChatInput) {
        aiChatInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                handleUserSendMessage();
            }
        });
    }

    window.sendAiChip = function (queryText) {
        if (!aiChatWindow.classList.contains('open')) {
            aiChatWindow.classList.add('open');
        }
        appendAiMessage('user', queryText);
        setTimeout(() => {
            const reply = generateAiReply(queryText);
            appendAiMessage('bot', reply);
        }, 350);
    };

    // Speech-to-Text Voice Dictation in Chat
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (SpeechRecognition && aiVoiceDictationBtn) {
        recognition = new SpeechRecognition();
        recognition.continuous = false;
        recognition.interimResults = false;
        recognition.lang = 'en-US';

        recognition.onstart = () => {
            aiVoiceDictationBtn.classList.add('listening');
            aiChatInput.placeholder = 'Listening to your voice...';
        };

        recognition.onresult = (event) => {
            const transcript = event.results[0][0].transcript;
            if (aiChatInput) {
                aiChatInput.value = transcript;
                handleUserSendMessage();
            }
        };

        recognition.onerror = () => {
            aiVoiceDictationBtn.classList.remove('listening');
            aiChatInput.placeholder = 'Type a message...';
        };

        recognition.onend = () => {
            aiVoiceDictationBtn.classList.remove('listening');
            aiChatInput.placeholder = 'Type a message...';
        };

        aiVoiceDictationBtn.addEventListener('click', () => {
            try {
                recognition.start();
            } catch (e) {
                recognition.stop();
            }
        });
    } else if (aiVoiceDictationBtn) {
        aiVoiceDictationBtn.style.display = 'none';
    }

    // =========================================================================
    // 11. LIVE AI VOICE CALL FEATURE (Interactive calling experience)
    // =========================================================================
    function playBeep(freq = 440, type = 'sine', duration = 0.15) {
        try {
            const AudioContext = window.AudioContext || window.webkitAudioContext;
            if (!AudioContext) return;
            const ctx = new AudioContext();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = type;
            osc.frequency.value = freq;
            osc.connect(gain);
            gain.connect(ctx.destination);
            gain.gain.setValueAtTime(0.2, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + duration);
            osc.start();
            osc.stop(ctx.currentTime + duration);
        } catch (e) { }
    }

    function animateVisualizer(active = true) {
        if (!aiVisualizer) return;
        const bars = aiVisualizer.querySelectorAll('.ai-viz-bar');
        bars.forEach(bar => {
            if (active) {
                const randomHeight = Math.floor(Math.random() * 32) + 8;
                bar.style.height = `${randomHeight}px`;
            } else {
                bar.style.height = '6px';
            }
        });
    }

    let vizInterval = null;

    let callRestartTimer = null;
    let callReplyInProgress = false;
    let callFatalRecognitionError = false;

    window.startAiVoiceCall = async function () {
        if (!aiCallModal) return;
        if (!SpeechRecognition) {
            aiCallModal.classList.add('active');
            if (aiCallStatus) aiCallStatus.textContent = 'Voice calling is not supported by this browser. Please use the latest Chrome browser.';
            return;
        }

        // Ask for microphone access directly from the user's call-button action.
        if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
            try {
                const permissionStream = await navigator.mediaDevices.getUserMedia({ audio: true });
                permissionStream.getTracks().forEach(track => track.stop());
            } catch (error) {
                aiCallModal.classList.add('active');
                if (aiCallStatus) {
                    aiCallStatus.textContent = error && (error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError')
                        ? 'Microphone access is blocked. Allow microphone permission for this website in your browser settings, then call again.'
                        : 'The microphone could not be started. Check that it is connected and not being used by another app.';
                }
                return;
            }
        }

        aiCallModal.classList.add('active');
        if (aiChatWindow) aiChatWindow.classList.remove('open');
        isCallActive = true;
        isMicMuted = false;
        callReplyInProgress = false;
        callFatalRecognitionError = false;
        callSeconds = 0;
        if (aiCallTimer) aiCallTimer.textContent = '00:00';
        if (aiCallStatus) aiCallStatus.textContent = 'Microphone ready. Connecting to M Nas AI...';
        if (aiCallMuteMicBtn) {
            aiCallMuteMicBtn.style.background = 'rgba(255, 255, 255, 0.15)';
            const icon = aiCallMuteMicBtn.querySelector('i');
            if (icon) icon.className = 'fas fa-microphone';
        }

        playBeep(480, 'sine', 0.2);
        callTimerInterval = setInterval(() => {
            if (!isCallActive) return;
            callSeconds++;
            const mins = String(Math.floor(callSeconds / 60)).padStart(2, '0');
            const secs = String(callSeconds % 60).padStart(2, '0');
            if (aiCallTimer) aiCallTimer.textContent = mins + ':' + secs;
        }, 1000);

        const greeting = "Hello! Welcome to M Nas Solutions. I am your AI assistant. I can hear your questions about our services, products, and appointments. What can I help you with today?";
        if (aiCallLiveSpeech) aiCallLiveSpeech.textContent = greeting;
        if (aiCallStatus) aiCallStatus.textContent = 'Connected • Speaking';
        vizInterval = setInterval(() => animateVisualizer(true), 120);

        speakText(greeting, () => {
            if (!isCallActive) return;
            clearInterval(vizInterval);
            animateVisualizer(false);
            startCallListening();
        });
    };

    function startCallListening() {
        if (!isCallActive || isMicMuted || callReplyInProgress || callFatalRecognitionError) return;
        if (!SpeechRecognition) {
            if (aiCallStatus) aiCallStatus.textContent = 'Speech recognition is unavailable in this browser.';
            return;
        }

        if (callRestartTimer) {
            clearTimeout(callRestartTimer);
            callRestartTimer = null;
        }

        try {
            if (callRecognition) {
                try {
                    callRecognition.onend = null;
                    callRecognition.abort();
                } catch (e) { }
                callRecognition = null;
            }

            const activeRecognition = new SpeechRecognition();
            callRecognition = activeRecognition;
            activeRecognition.continuous = false;
            activeRecognition.interimResults = true;
            activeRecognition.maxAlternatives = 1;
            activeRecognition.lang = 'en-US';

            let finalTranscript = '';
            activeRecognition.onstart = () => {
                if (isCallActive && aiCallStatus) aiCallStatus.textContent = 'Connected • Listening to you. Speak now.';
            };

            activeRecognition.onresult = (event) => {
                let interimTranscript = '';
                for (let i = event.resultIndex; i < event.results.length; i++) {
                    const transcript = event.results[i][0].transcript || '';
                    if (event.results[i].isFinal) finalTranscript += transcript;
                    else interimTranscript += transcript;
                }
                const shownText = (finalTranscript || interimTranscript).trim();
                if (shownText && aiCallLiveSpeech) aiCallLiveSpeech.textContent = 'You: "' + shownText + '"';

                if (finalTranscript.trim()) {
                    const userVoiceText = finalTranscript.trim();
                    callReplyInProgress = true;
                    if (aiCallStatus) aiCallStatus.textContent = 'I heard you • Preparing an answer...';

                    setTimeout(() => {
                        if (!isCallActive) return;
                        const aiReply = generateAiReply(userVoiceText);
                        if (aiCallLiveSpeech) aiCallLiveSpeech.textContent = 'M Nas AI: "' + aiReply + '"';
                        if (aiCallStatus) aiCallStatus.textContent = 'Connected • Speaking';
                        clearInterval(vizInterval);
                        vizInterval = setInterval(() => animateVisualizer(true), 120);

                        speakText(aiReply, () => {
                            if (!isCallActive) return;
                            clearInterval(vizInterval);
                            animateVisualizer(false);
                            callReplyInProgress = false;
                            startCallListening();
                        });
                    }, 350);
                }
            };

            activeRecognition.onerror = (event) => {
                const error = event && event.error ? event.error : 'unknown';
                if (!isCallActive) return;
                if (error === 'not-allowed' || error === 'service-not-allowed') {
                    callFatalRecognitionError = true;
                    if (aiCallStatus) aiCallStatus.textContent = 'Microphone permission was denied. Allow microphone access for this website and start the call again.';
                } else if (error === 'audio-capture') {
                    callFatalRecognitionError = true;
                    if (aiCallStatus) aiCallStatus.textContent = 'No microphone was detected. Check your phone microphone and permissions.';
                } else if (error === 'network') {
                    if (aiCallStatus) aiCallStatus.textContent = 'Speech service connection problem. Reconnecting...';
                } else if (error === 'no-speech') {
                    if (aiCallStatus) aiCallStatus.textContent = 'I did not hear you. Listening again...';
                } else {
                    if (aiCallStatus) aiCallStatus.textContent = 'Microphone issue (' + error + '). Trying again...';
                }
            };

            activeRecognition.onend = () => {
                if (callRecognition === activeRecognition) callRecognition = null;
                if (isCallActive && !isMicMuted && !callReplyInProgress && !callFatalRecognitionError) {
                    if (aiCallStatus) aiCallStatus.textContent = 'Listening again... Please speak.';
                    callRestartTimer = setTimeout(() => {
                        callRestartTimer = null;
                        startCallListening();
                    }, 500);
                }
            };

            activeRecognition.start();
        } catch (error) {
            if (isCallActive && !callReplyInProgress && !callFatalRecognitionError) {
                if (aiCallStatus) aiCallStatus.textContent = 'Reconnecting to microphone...';
                callRestartTimer = setTimeout(() => {
                    callRestartTimer = null;
                    startCallListening();
                }, 900);
            }
        }
    }

    function endAiVoiceCall() {
        isCallActive = false;
        callReplyInProgress = false;
        callFatalRecognitionError = false;
        if (callRestartTimer) { clearTimeout(callRestartTimer); callRestartTimer = null; }
        clearInterval(callTimerInterval);
        clearInterval(vizInterval);
        animateVisualizer(false);

        if (callRecognition) {
            try { callRecognition.abort(); } catch (e) { }
        }
        if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel();
        }

        playBeep(320, 'sine', 0.25);
        if (aiCallModal) aiCallModal.classList.remove('active');
    }

    if (aiStartVoiceCallBtn) {
        aiStartVoiceCallBtn.addEventListener('click', startAiVoiceCall);
    }

    if (aiCallEndBtn) {
        aiCallEndBtn.addEventListener('click', endAiVoiceCall);
    }

    if (aiCallSwitchChatBtn) {
        aiCallSwitchChatBtn.addEventListener('click', () => {
            endAiVoiceCall();
            if (aiChatWindow) aiChatWindow.classList.add('open');
        });
    }

    if (aiCallMuteMicBtn) {
        aiCallMuteMicBtn.addEventListener('click', () => {
            isMicMuted = !isMicMuted;
            const icon = aiCallMuteMicBtn.querySelector('i');
            if (isMicMuted) {
                aiCallMuteMicBtn.style.background = '#EF4444';
                if (icon) icon.className = 'fas fa-microphone-slash';
                if (callRecognition) {
                    try { callRecognition.abort(); } catch (e) { }
                }
            } else {
                aiCallMuteMicBtn.style.background = 'rgba(255, 255, 255, 0.15)';
                if (icon) icon.className = 'fas fa-microphone';
                if (isCallActive) startCallListening();
            }
        });
    }

    // =========================================================================
    // Admin access is not exposed through public-page logo gestures.

    // 12. NOTIFICATION BELL — toggle dropdown & status lookup
    // =========================================================================
    const notifBellBtn        = document.getElementById('notifBellBtn');
    const notifBellBtnMobile  = document.getElementById('notifBellBtnMobile');
    const notifDropdown       = document.getElementById('notifDropdown');
    const notifCloseBtn       = document.getElementById('notifCloseBtn');
    const notifList           = document.getElementById('notifList');
    const notifBadge          = document.getElementById('notifBadge');
    const notifBadgeMobile    = document.getElementById('notifBadgeMobile');
    const notifLookupForm     = document.getElementById('notifLookupForm');
    const notifLookupInput    = document.getElementById('notifLookupInput');

    function toggleNotifDropdown() {
        if (!notifDropdown) return;
        const isOpen = notifDropdown.classList.contains('open');
        notifDropdown.classList.toggle('open', !isOpen);
        notifDropdown.setAttribute('aria-hidden', isOpen ? 'true' : 'false');
    }

    function closeNotifDropdown() {
        if (notifDropdown) {
            notifDropdown.classList.remove('open');
            notifDropdown.setAttribute('aria-hidden', 'true');
        }
    }

    if (notifBellBtn)       notifBellBtn.addEventListener('click', e => { e.stopPropagation(); toggleNotifDropdown(); });
    if (notifBellBtnMobile) notifBellBtnMobile.addEventListener('click', e => { e.stopPropagation(); toggleNotifDropdown(); });
    if (notifCloseBtn)      notifCloseBtn.addEventListener('click', closeNotifDropdown);

    document.addEventListener('click', (e) => {
        if (notifDropdown && notifDropdown.classList.contains('open')) {
            if (!notifDropdown.contains(e.target) && e.target !== notifBellBtn && e.target !== notifBellBtnMobile) {
                closeNotifDropdown();
            }
        }
    });

    // --- Play chime sound ---
    function playChime() {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            [523, 659, 784].forEach((freq, i) => {
                const osc  = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.frequency.value = freq;
                osc.type = 'sine';
                gain.gain.setValueAtTime(0.3, ctx.currentTime + i * 0.18);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + i * 0.18 + 0.4);
                osc.start(ctx.currentTime + i * 0.18);
                osc.stop(ctx.currentTime + i * 0.18 + 0.4);
            });
        } catch(e) {}
    }

    // --- Render notification cards ---
    function renderNotifCards(bookings) {
        if (!notifList) return;
        if (!bookings || bookings.length === 0) {
            notifList.innerHTML = `<div style="text-align:center;padding:2rem 1rem;color:var(--text-muted);">
                <i class="fas fa-bell-slash" style="font-size:2rem;margin-bottom:0.75rem;opacity:0.5;"></i>
                <p>No bookings found for that email/phone.</p>
            </div>`;
            return;
        }

        let confirmedCount = 0;
        const html = bookings.map(b => {
            const isConfirmed = (b.status || '').toLowerCase() === 'confirmed';
            const isCancelled = (b.status || '').toLowerCase() === 'cancelled';
            if (isConfirmed) confirmedCount++;

            const statusColor = isConfirmed ? 'var(--secondary)' : isCancelled ? 'var(--error)' : 'var(--accent)';
            const icon = isConfirmed ? 'fa-check-circle' : isCancelled ? 'fa-times-circle' : 'fa-clock';
            const cls  = isConfirmed ? 'confirmed' : isCancelled ? 'cancelled' : 'pending';

            const waMsg = encodeURIComponent(
                `Hello M Nas Solutions,\nI am following up on my appointment for *${b.service}* on ${b.booking_date}.\nBooking Ref: #${b.id}\nMy name: ${b.name}`
            );

            return `<div class="notif-card ${cls}">
                <div class="notif-title">
                    <i class="fas ${icon}" style="color:${statusColor}"></i>
                    ${isConfirmed ? '🎉 Appointment ACCEPTED!' : isCancelled ? '❌ Appointment Cancelled' : '⏳ Appointment Pending'}
                </div>
                <div class="notif-desc">
                    <strong>${b.name}</strong> — ${b.service}<br>
                    📅 ${b.booking_date}${b.booking_time ? ' at ' + b.booking_time : ''}
                    ${isConfirmed ? '<br><strong style="color:var(--secondary)">✅ Your appointment has been confirmed by M Nas Solutions!</strong>' : ''}
                </div>
                <div class="notif-time">Booked: ${b.created_at ? new Date(b.created_at).toLocaleDateString() : ''} • Status: <strong>${b.status}</strong></div>
                <div class="notif-actions">
                    <a href="https://wa.me/2347069036157?text=${waMsg}" target="_blank" class="notif-whatsapp-btn">
                        <i class="fab fa-whatsapp"></i> WhatsApp Us
                    </a>
                </div>
            </div>`;
        }).join('');

        notifList.innerHTML = html;

        // Update badge
        if (confirmedCount > 0) {
            if (notifBadge)       { notifBadge.textContent = confirmedCount; notifBadge.classList.add('active'); }
            if (notifBadgeMobile) { notifBadgeMobile.textContent = confirmedCount; notifBadgeMobile.classList.add('active'); }
            playChime();

            if ('Notification' in window && Notification.permission === 'default') {
                Notification.requestPermission();
            }
            if ('Notification' in window && Notification.permission === 'granted') {
                new Notification('🎉 Appointment Accepted!', {
                    body: `Your M Nas Solutions appointment has been confirmed!`,
                    icon: './logo.png'
                });
            }

            // Show big toast
            showToast(
                '🎉 Appointment ACCEPTED & CONFIRMED!',
                'Great news! Your appointment with M Nas Solutions has been accepted. We look forward to serving you!',
                'success'
            );
        }
    }

    // --- Lookup form submission ---
    if (notifLookupForm) {
        notifLookupForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const query = notifLookupInput ? notifLookupInput.value.trim() : '';
            if (!query) return;

            if (notifList) notifList.innerHTML = '<div style="text-align:center;padding:1.5rem;color:var(--text-muted);"><i class="fas fa-spinner fa-spin" style="font-size:1.5rem;"></i><p style="margin-top:0.5rem;">Looking up appointment…</p></div>';

            if (window.location.protocol.startsWith('http')) {
                fetch(`check_status.php?query=${encodeURIComponent(query)}`, {
                    headers: { 'Accept': 'application/json' }
                })
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'success') {
                        renderNotifCards(data.bookings);
                    } else {
                        // Check localStorage as fallback
                        const local = JSON.parse(localStorage.getItem('mnas_bookings') || '[]');
                        const matches = local.filter(b =>
                            (b.email && b.email.toLowerCase() === query.toLowerCase()) ||
                            (b.phone && b.phone === query)
                        );
                        if (matches.length > 0) {
                            renderNotifCards(matches);
                        } else {
                            renderNotifCards([]);
                        }
                    }
                })
                .catch(() => {
                    const local = JSON.parse(localStorage.getItem('mnas_bookings') || '[]');
                    const matches = local.filter(b =>
                        (b.email && b.email.toLowerCase() === query.toLowerCase()) ||
                        (b.phone && b.phone === query)
                    );
                    renderNotifCards(matches);
                });
            } else {
                // Offline fallback
                const local = JSON.parse(localStorage.getItem('mnas_bookings') || '[]');
                const matches = local.filter(b =>
                    (b.email && b.email.toLowerCase() === query.toLowerCase()) ||
                    (b.phone && b.phone === query)
                );
                renderNotifCards(matches);
            }
        });
    }

    // --- Auto-poll every 60s to check if any local bookings got confirmed ---
    setInterval(() => {
        const local = JSON.parse(localStorage.getItem('mnas_bookings') || '[]');
        if (local.length === 0) return;
        const emails = [...new Set(local.map(b => b.email).filter(Boolean))];
        if (!emails.length || !window.location.protocol.startsWith('http')) return;

        fetch(`check_status.php?query=${encodeURIComponent(emails[0])}`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success') {
                const confirmed = data.bookings.filter(b => (b.status || '').toLowerCase() === 'confirmed');
                if (confirmed.length > 0) {
                    if (notifBadge)       { notifBadge.textContent = confirmed.length; notifBadge.classList.add('active'); }
                    if (notifBadgeMobile) { notifBadgeMobile.textContent = confirmed.length; notifBadgeMobile.classList.add('active'); }
                }
            }
        })
        .catch(() => {});
    }, 60000);


    // Public product gallery (published items only)
    const productGrid = document.getElementById('publicProductGrid');
    if (productGrid) {
        fetch('/api/products', { headers: { 'Accept': 'application/json' } })
            .then(r => { if (!r.ok) throw new Error('Products unavailable'); return r.json(); })
            .then(data => {
                const products = Array.isArray(data.products) ? data.products : [];
                if (!products.length) { productGrid.innerHTML = '<p class="products-loading">New products will be displayed here soon.</p>'; return; }
                productGrid.innerHTML = products.map(p => {
                    const name = String(p.name || 'Product').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
                    const desc = String(p.description || '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
                    const category = String(p.category || 'Product').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
                    const rawPrice = String(p.price || ""); 
                    const numericPrice = Number(rawPrice.replace(/[^0-9.-]/g, ""));
                    const price = rawPrice ? (Number.isFinite(numericPrice) && numericPrice > 0 ? new Intl.NumberFormat("en-NG", { style: "currency", currency: "NGN", maximumFractionDigits: 2 }).format(numericPrice) : rawPrice) : "Price on request";
                    const media = p.image_url ? '<img src="'+p.image_url+'" alt="'+name+'" loading="lazy">' : '<div class="public-product-placeholder"><i class="fas fa-box-open"></i></div>';
                    const video = p.video_url ? '<div class="public-product-video"><strong>Product video</strong><video controls preload="metadata" playsinline src="'+p.video_url+'"></video></div>' : '';
                    return '<article class="public-product-card"><div class="public-product-image">'+media+'</div><div class="public-product-copy"><span class="public-product-category">'+category+'</span><h3>'+name+'</h3><p>'+desc+'</p><strong>'+price+'</strong><div class="public-product-actions"><a href="https://wa.me/2347069036157?text='+encodeURIComponent('Hello M Nas Solutions, I am interested in '+p.name)+ '" target="_blank" rel="noopener noreferrer"><i class="fab fa-whatsapp"></i> Enquire on WhatsApp</a></div>'+video+'</div></article>';
                }).join('');
            })
            .catch(() => { productGrid.innerHTML = '<p class="products-loading">Products could not be loaded right now. Please try again later.</p>'; });
    }

    // =========================================================================
    // 13. DYNAMIC CONTENT HYDRATION FROM SUPABASE
    // =========================================================================
    if (window.location.protocol.startsWith('http') || window.location.protocol === 'file:') {
        fetch('/api/site-content')
            .then(r => r.json())
            .then(data => {
                if (!data || !data.content) return;
                document.querySelectorAll('[data-content]').forEach(el => {
                    const key = el.getAttribute('data-content');
                    if (data.content[key] !== undefined) {
                        el.textContent = data.content[key];
                    }
                });
                if (data.content.site_logo_url) {
                    document.querySelectorAll('img.logo-img, img.site-brand-logo').forEach(img => {
                        img.onerror = () => { img.onerror = null; img.src = '/m-nas-booking-logo.svg'; };
                        img.src = data.content.site_logo_url;
                    });
                    const icon = document.querySelector('link[rel="icon"]');
                    if (icon) icon.href = data.content.site_logo_url;
                }
                if (data.content.site_title) document.title = data.content.site_title;
            })
            .catch(() => {});
    }
});