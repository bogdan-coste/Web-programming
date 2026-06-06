/**
 * extern.js - Shared JS utilities for PMS.
 * Note: request-form.php has its own project data injection from PHP.
 * This file handles carousel and form binding on pages that need it,
 * but actual project data is injected server-side.
 */
$(function () {

    
    const slideData = [
        { img: "img/slide_stats.png", text: "Statistici in timp real", link: "stats.php" },
        { img: "img/slide_add.png", text: "Adauga Proiecte", link: "second-page.php" },
        { img: "img/slide_res.png", text: "Gestionare Resurse", link: "request-form.php" }
    ];
    let currentIndex = 0;

    function updateSlide() {
        const slide = slideData[currentIndex];
        const $carousel = $("#pms-carousel");
        if (!$carousel.length) return;
        $carousel.css("background-image", `url('${slide.img}')`);
        $("#slide-text").text(slide.text);
        $("#slide-link").attr("href", slide.link);
    }

    $("#nextBtn").on("click", () => {
        currentIndex = (currentIndex + 1) % slideData.length;
        updateSlide();
    });

    $("#prevBtn").on("click", () => {
        currentIndex = (currentIndex - 1 + slideData.length) % slideData.length;
        updateSlide();
    });

    setInterval(() => $("#nextBtn").click(), 4000);

    // Form validation for resource requests
    $(".animatie-intrare").on("submit", function (e) {
        let esteValid = true;
        $("input, textarea, select").removeClass("control-invalid");

        const $cost = $("#cost_estimat");
        if ($cost.length && !$cost.is(":disabled")) {
            if (parseFloat($cost.val()) <= 0 || isNaN(parseFloat($cost.val()))) {
                $cost.addClass("control-invalid");
                esteValid = false;
            }
        }

        const $email = $("#email_contact");
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if ($email.length && !re.test($email.val())) {
            $email.addClass("control-invalid");
            esteValid = false;
        }

        const $just = $("#justificare");
        if ($just.length && !$just.is(":disabled") && $.trim($just.val()) === "") {
            $just.addClass("control-invalid");
            esteValid = false;
        }

        if (!esteValid) {
            e.preventDefault();
            alert("Errors in the form!");
        }
    });

    const actualizeazaStari = () => {
        const nimicBifat = !$("#resurse_hardware").is(":checked") &&
            !$("#resurse_software").is(":checked") &&
            !$("#resurse_buget").is(":checked");

        $("#cost_estimat").prop("disabled", nimicBifat);
        if (nimicBifat) $("#cost_estimat").val("");

        const areCost = $.trim($("#cost_estimat").val()) !== "";
        $("#justificare").prop("disabled", !areCost);
        if (!areCost) $("#justificare").val("");
    };

    $("#resurse_hardware, #resurse_software, #resurse_buget").on("change", actualizeazaStari);
    $("#cost_estimat").on("input", actualizeazaStari);

    updateSlide();
    actualizeazaStari();
});