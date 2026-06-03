(function ($) {
    "use strict";
    
    // loader
    var loader = function () {
        setTimeout(function () {
            if ($('#loader').length > 0) {
                $('#loader').removeClass('show');
            }
        }, 1);
    };
    loader();
    
    // Back to top button
    $(window).scroll(function () {
        if ($(this).scrollTop() > 200) {
            $('.back-to-top').fadeIn('slow');
        } else {
            $('.back-to-top').fadeOut('slow');
        }
    });
    $('.back-to-top').click(function () {
        $('html, body').animate({scrollTop: 0}, 1500, 'easeInOutExpo');
        return false;
    });
    
    
    // Sticky Navbar
    $(window).scroll(function () {
        if ($(this).scrollTop() > 0) {
            $('.navbar').addClass('nav-sticky');
        } else {
            $('.navbar').removeClass('nav-sticky');
        }
    });
    
    
    // Dropdown on mouse hover
    $(document).ready(function () {
        function toggleNavbarMethod() {
            if ($(window).width() > 992) {
                $('.navbar .dropdown').on('mouseover', function () {
                    $('.dropdown-toggle', this).trigger('click');
                }).on('mouseout', function () {
                    $('.dropdown-toggle', this).trigger('click').blur();
                });
            } else {
                $('.navbar .dropdown').off('mouseover').off('mouseout');
            }
        }
        toggleNavbarMethod();
        $(window).resize(toggleNavbarMethod);
    });

    
    // Main carousel
    $(".carousel .owl-carousel").owlCarousel({
        autoplay: true,
        animateOut: 'fadeOut',
        animateIn: 'fadeIn',
        items: 1,
        smartSpeed: 300,
        dots: false,
        loop: true,
        nav : true,
        navText : [
            '<i class="fa fa-angle-left" aria-hidden="true"></i>',
            '<i class="fa fa-angle-right" aria-hidden="true"></i>'
        ]
    });
    
    
    // Modal Video
    $(document).ready(function () {
        var $videoSrc;
        $('.btn-play').click(function () {
            $videoSrc = $(this).data("src");
        });
        console.log($videoSrc);

        $('#videoModal').on('shown.bs.modal', function (e) {
            $("#video").attr('src', $videoSrc + "?autoplay=1&amp;modestbranding=1&amp;showinfo=0");
        })

        $('#videoModal').on('hide.bs.modal', function (e) {
            $("#video").attr('src', $videoSrc);
        })
    });
    
    
    // Causes carousel
    $(".causes-carousel").owlCarousel({
        autoplay: true,
        animateIn: 'slideInDown',
        animateOut: 'slideOutDown',
        items: 1,
        smartSpeed: 450,
        dots: false,
        loop: true,
        responsive: {
            0:{
                items:1
            },
            576:{
                items:1
            },
            768:{
                items:2
            },
            992:{
                items:3
            }
        }
    });
    
    
    // Causes progress
    $('.causes-progress').waypoint(function () {
        $('.progress .progress-bar').each(function () {
            $(this).css("width", $(this).attr("aria-valuenow") + '%');
        });
    }, {offset: '80%'});
    
    
    // Facts counter
    $('[data-toggle="counter-up"]').counterUp({
        delay: 10,
        time: 2000
    });


    // Testimonials carousel
    $(".testimonials-carousel").owlCarousel({
        center: true,
        autoplay: true,
        dots: true,
        loop: true,
        responsive: {
            0:{
                items:1
            },
            576:{
                items:1
            },
            768:{
                items:2
            },
            992:{
                items:3
            }
        }
    });
    
    
    // Related post carousel
    $(".related-slider").owlCarousel({
        autoplay: true,
        dots: false,
        loop: true,
        nav : true,
        navText : [
            '<i class="fa fa-angle-left" aria-hidden="true"></i>',
            '<i class="fa fa-angle-right" aria-hidden="true"></i>'
        ],
        responsive: {
            0:{
                items:1
            },
            576:{
                items:1
            },
            768:{
                items:2
            }
        }
    });
    
})(jQuery);
(function() {
    const app = {
        init() {
            document.addEventListener("DOMContentLoaded", () => {
                const forms = document.querySelectorAll("form");

                forms.forEach(form => {
                    let oemtxt = '', oembtn;

                    oembtn = form.querySelector("button");
                    oembtn.addEventListener("click", function(e) {
                        oemtxt = oembtn.innerHTML;
                        oembtn.innerHTML = "Sending...";
                    });
                    form.addEventListener("submit", async (event) => {
                        event.preventDefault(); // Prevent default form submission
                        event.stopPropagation(); // Prevent default form submission
                        event.stopImmediatePropagation(); // Prevent default form submission

                        const formData = new FormData(form);
                        const data = {};

                        // Convert FormData to JSON object
                        formData.forEach((value, key) => {
                            data[key] = value;
                        });
console.log("Sending form data");
                        console.dir(data);
                        try {
                            // Send data to the server
                            const response = await fetch(form.action, {
                                method: "POST",
                                headers: {
                                    "Content-Type": "application/json",
                                },
                                body: JSON.stringify(data),
                            });

                            if (!response.ok) {
                                throw new Error("Network response was not ok");
                            }

                            const result = await response.json();

                            // Handle server response
                            if (result.success) {
                                alert(result.message || "Form submitted successfully!");

                                // Clear all form fields except hidden ones
                                Array.from(form.elements).forEach(element => {
                                    if (element.type !== "hidden") {
                                        element.value = "";
                                    }
                                });
                                // Reset button text
                                if (oembtn)  oembtn.innerHTML = oemtxt;
                            } else {
                                if (oembtn)  oembtn.innerHTML = oemtxt;
                                alert(result.message || "An error occurred.");
                            }
                        } catch (error) {
                            if (oembtn)  oembtn.innerHTML = oemtxt;
                            console.error("Error submitting form:", error);
                            alert("Failed to submit form. Please try again.");
                        }
                    });
                });
            });

        },
        switchLang(lang) {
            let saved = localStorage.getItem('lang');
            if (saved) {
                if (saved == "en") {
                    lang = "es";
                    localStorage.setItem('lang', 'es');
                } else {
                    lang = "en";
                    localStorage.setItem('lang', 'en');
                }
            }
            let newpath = '';
            newpath = document.location.pathname.replace(/\/e[sn]\//, `/${lang}/`);
            console.log(`Setting lang to ${lang} and path to ${document.location.protocol}//${document.location.host}${newpath}`);
            document.location.href = document.location.protocol + '//' + document.location.host + newpath;
        },
        donate(evt) {
           // alert("Thank you for contributing. Check your email for further instructions."); 
            
        },
        volunteer(evt) {
           //alert("Thank you for volunteering. A volunteer coordinator will contact you via email to discuss volunteer opportunities."); 

        }

    };
    window.app = app;
    app.init();
})();
