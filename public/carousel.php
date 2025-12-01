<?php
require_once __DIR__ . "/../includes/conexao.php";

// Função para buscar posts para o carrossel
function getCarouselPosts($pdo, $limit = 5) {
    try {
        $stmt = $pdo->prepare("SELECT id, titulo, imagem FROM posts WHERE status = 1 AND imagem IS NOT NULL ORDER BY carousel_order ASC, data_criacao DESC LIMIT :limit");
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erro ao carregar posts para o carrossel: " . $e->getMessage());
        return [];
    }
}

$carousel_posts = getCarouselPosts($pdo);

if (empty($carousel_posts)) {
    // Se não houver posts, não renderiza o carrossel
    return;
}

?>

<style>
    .carousel-container {
        width: 100%;
        max-width: 1400px; /* Aumenta a largura máxima do carousel */
        overflow: hidden;
        position: relative;
        margin: 0 auto;
        padding-left: 0;
        padding-right: 0;
    }

    .carousel-wrapper {
        display: flex;
        transition: transform 0.3s ease;
    }

    .carousel-slide {
        min-width: 100%;
        box-sizing: border-box;
        position: relative;
        max-width: 1400px; /* Garante que cada slide ocupe toda a largura do container */
        margin: 0 auto;
    }

    .carousel-slide img {
        width: 100%;
        height: 350px; /* Altura fixa para o carrossel */
        object-fit: cover;
        display: block;
        border-radius: 20px; /* valor ajustável */
    }

    .carousel-caption {
        position: absolute;
        bottom: 20px;
        left: 50%;
        transform: translateX(-50%);
        background-color: rgba(0, 0, 0, 0.6);
        color: white;
        padding: 10px 20px;
        border-radius: 5px;
        text-align: center;
        max-width: 80%;
    }

    .carousel-caption h3 {
        margin: 0;
        font-size: 1.5em;
    }

    .carousel-nav-button {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        background-color: rgba(0, 0, 0, 0.5);
        color: white;
        border: none;
        padding: 10px;
        cursor: pointer;
        font-size: 2em;
        z-index: 10;
        border-radius: 50%;
        width: 50px;
        height: 50px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .carousel-nav-button.prev {
        left: 10px;
    }

    .carousel-nav-button.next {
        right: 10px;
    }

    .carousel-indicators {
        position: absolute;
        bottom: 10px;
        left: 50%;
        transform: translateX(-50%);
        display: flex;
        gap: 8px;
        z-index: 10;
    }

    .carousel-indicator {
        width: 12px;
        height: 12px;
        background-color: rgba(255, 255, 255, 0.5);
        border-radius: 50%;
        cursor: pointer;
        transition: background-color 0.3s ease;
    }

    .carousel-indicator.active {
        background-color: white;
    }
</style>

<div class="carousel-container">
    <div class="carousel-wrapper">
        <?php foreach ($carousel_posts as $post): ?>
            <div class="carousel-slide">
                <a href="post.php?id=<?php echo htmlspecialchars($post["id"]); ?>">
                    <img src="/uploads/imagens/<?php echo htmlspecialchars($post["imagem"]); ?>" alt="<?php echo htmlspecialchars($post["titulo"]); ?>">
                    <div class="carousel-caption">
                        <h3><?php echo htmlspecialchars($post["titulo"]); ?></h3>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>

    <button class="carousel-nav-button prev">&#10094;</button>
    <button class="carousel-nav-button next">&#10095;</button>

    <div class="carousel-indicators">
        <?php for ($i = 0; $i < count($carousel_posts); $i++): ?>
            <div class="carousel-indicator" data-slide-to="<?php echo $i; ?>"></div>
        <?php endfor; ?>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const carouselWrapper = document.querySelector(".carousel-wrapper");
        const slides = document.querySelectorAll(".carousel-slide");
        const prevButton = document.querySelector(".carousel-nav-button.prev");
        const nextButton = document.querySelector(".carousel-nav-button.next");
        const indicatorsContainer = document.querySelector(".carousel-indicators");
        const indicators = document.querySelectorAll(".carousel-indicator");
        const totalSlides = slides.length;
        let currentIndex = 0;
        let autoAdvanceInterval;

        function updateCarousel() {
            carouselWrapper.style.transform = `translateX(${-currentIndex * 100}%)`;
            indicators.forEach((indicator, index) => {
                if (index === currentIndex) {
                    indicator.classList.add("active");
                } else {
                    indicator.classList.remove("active");
                }
            });
        }

        function goToSlide(index) {
            currentIndex = (index + totalSlides) % totalSlides;
            updateCarousel();
        }

        function nextSlide() {
            goToSlide(currentIndex + 1);
        }

        function prevSlide() {
            goToSlide(currentIndex - 1);
        }

        function startAutoAdvance() {
            autoAdvanceInterval = setInterval(nextSlide, 5000);
        }

        function stopAutoAdvance() {
            clearInterval(autoAdvanceInterval);
        }

        // Event Listeners
        nextButton.addEventListener("click", () => {
            stopAutoAdvance();
            nextSlide();
            startAutoAdvance();
        });

        prevButton.addEventListener("click", () => {
            stopAutoAdvance();
            prevSlide();
            startAutoAdvance();
        });

        indicatorsContainer.addEventListener("click", (event) => {
            if (event.target.classList.contains("carousel-indicator")) {
                stopAutoAdvance();
                const slideIndex = parseInt(event.target.dataset.slideTo);
                goToSlide(slideIndex);
                startAutoAdvance();
            }
        });

        // Pause on hover
        carouselWrapper.addEventListener("mouseenter", stopAutoAdvance);
        carouselWrapper.addEventListener("mouseleave", startAutoAdvance);

        // Initial setup
        updateCarousel();
        startAutoAdvance();
    });
</script>


