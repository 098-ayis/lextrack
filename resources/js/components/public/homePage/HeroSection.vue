<template>
  <section class="hero-section">
    <div class="hero-container">
      <div class="hero-text text-left">
      <h1>
          <span class="text-white">BU LEGAL AFFAIRS</span>
          <span class="text-purple">OFFICE PORTAL</span>
        </h1>
        <p class="lead text-white">
          Submit documents, track requests, and get official
          updates from the BU Legal Affairs Office.
        </p>
        <p class="hours text-gray">Office hours : Monday - Friday, 8:00 AM - 5:00 PM</p>

        <div class="hero-ctas">
          <button class="btn btn-solid" type="button" @click="goTo('/login')">
            SUBMIT A DOCUMENT
          </button>
          
          <button class="btn btn-outline" type="button" @click="goTo('/track')">
            TRACK A DOCUMENT
          </button>
        </div>
      </div>
    </div>

    <div 
      class="hero-image-circle" 
      :style="{ backgroundImage: `url(${bgImage})` }"
    ></div>
  </section>
</template>

<script setup>
import { useRouter } from 'vue-router'
import bgImage from '../../../../images/hero-bg.png'

const router = useRouter()

function goTo(path) {
  router.push(path)
}
</script>

<style scoped>
.hero-section {
  background-color: #0F172A;
  min-height: 100vh;
  display: flex;
  align-items: center;
  padding: 100px 0 40px;
  overflow: hidden;
  position: relative;
}

.hero-container {
  width: 100%;
  max-width: none !important;
  margin: 0 auto !important;
  padding: 0 96px !important;
  position: relative;
  z-index: 2;
}

.hero-text {
  max-width: 820px;
  margin-left: 0 !important; 
  transform: none !important; 
  position: relative;
  z-index: 2;
  transition: transform 0.6s ease-out;
}

.hero-text h1 {
  font-size: clamp(60px, 4.25vw, 72px);
  font-weight: 800;
  line-height: 1.12;
  margin-bottom: 42px;
  letter-spacing: 0.02em;
}

.hero-text h1 > span {
  display: block;
  white-space: nowrap;
}

.text-white { color: #ffffff; }
.text-purple { color: #6b77ff; }

.lead {
  max-width: 760px;
  font-size: 24px;
  color: #f1f5f9;
  margin-bottom: 8px;
  line-height: 1.55;
}

.hours {
  font-size: 18px;
  color: #cbd5e1;
  margin-bottom: 0;
}

.hero-ctas {
  display: flex;
  gap: 20px; 
  flex-wrap: wrap;
  margin-top: 48px !important;
}

.btn {
  min-width: 300px;
  padding-top: 17px !important;
  padding-bottom: 17px !important;
  padding-left: 44px !important;
  padding-right: 44px !important;
  
  border-radius: 8px;
  font-size: 18px !important;
  font-weight: 700 !important;
  letter-spacing: 0.04em;
  cursor: pointer;
  border: 2px solid transparent;
  transition: all 0.25s ease;
  text-transform: uppercase;
  
  white-space: nowrap !important; 
}

.btn-solid {
  background: #6b77ff;
  color: #ffffff;
}

.btn-solid:hover {
  background: #5a65e0;
}

.btn-outline {
  background: #ffffff;
  color: #6b77ff;
}

.btn-outline:hover {
  background: #f1f5f9;
}

.hero-image-circle {
  position: absolute;
  right: 0; 
  top: 60%;
  transform: translate(45%, -65%); 
  width: 1400px;
  height: 1400px;
  border-radius: 50%;
  background-size: auto 94%;
  background-position: 54% bottom;
  background-repeat: no-repeat;
  border: 32px solid #6b77ff; 
  box-shadow: 0 0 0 32px #ffffff; 
  z-index: 1;
  pointer-events: none;
  transition: transform 0.6s ease-out, top 0.6s ease-out, right 0.6s ease-out;
}

/* Scale the artwork down on smaller desktop/tablet widths while keeping it
   beside the copy. */
@media (max-width: 1920px) {
  .hero-section {
    padding: 160px 0 72px;
  }

  .hero-container {
    max-width: none !important;
    padding: 0 96px !important;
    margin-top: 24px !important;
  }

  .hero-text {
    max-width: 60%;
  }

  .lead {
    max-width: 760px;
  }

  .hero-image-circle {
    top: 36%;
    right: -37vw;
    transform: translateY(-50%);
    width: min(82vw, 1400px);
    height: min(82vw, 1400px);
    border-width: 32px;
    box-shadow: 0 0 0 32px #ffffff;
  }
}

@media (max-width: 1024px) {
  .hero-container { padding: 0 24px !important; }
}

/* Switch to the background-image layout before the copy reaches the circle. */
@media (max-width: 1100px) {
  .hero-section {
    display: flex;
    min-height: 100vh;
    align-items: center;
    padding: 120px 0 72px;
    isolation: isolate;
  }

  .hero-container {
    box-sizing: border-box;
    max-width: none !important;
    margin-top: 0 !important;
    margin-left: auto !important;
    margin-right: auto !important;
    padding: 0 32px !important;
    display: flex;
    justify-content: flex-start;
    position: static;
  }

  .hero-text {
    position: absolute;
    top: 50%;
    left: 96px;
    width: calc(100% - 192px);
    max-width: 760px;
    flex: none;
    margin: 0 !important;
    text-align: left !important;
    transform: translateY(-50%) !important;
  }

  .hero-text .lead,
  .hero-text .hours {
    margin-left: 0;
    margin-right: 0;
    text-align: left;
  }

  .hero-text h1 {
    font-size: 52px;
    width: 100%;
    margin-left: 0;
    margin-right: 0;
    text-align: left !important;
    transform: scaleX(min(1, calc((100vw - 36px) / 560px)));
    transform-origin: center;
  }

  .hero-text h1 > span {
    text-align: left !important;
  }

  .hero-ctas {
    justify-content: flex-start;
  }

  .lead {
    max-width: 620px;
    font-size: 19px;
  }

  .hours {
    font-size: 15px;
  }

  .btn {
    min-width: 0;
    font-size: 15px !important;
  }

  .hero-image-circle {
    position: absolute;
    inset: 0;
    top: 0;
    right: auto;
    transform: none;
    width: 100%;
    height: 100%;
    margin: 0;
    border: 0;
    border-radius: 0;
    box-shadow: none;
    background-size: cover;
    background-position: center;
    opacity: 0.2;
    z-index: 0;
  }
}

@media (max-width: 768px) {
  .hero-section {
    padding-top: 96px;
  }

  .hero-image-circle {
    width: 100%;
    height: 100%;
    margin: 0;
    border: 0;
    box-shadow: none;
    opacity: 0.18;
  }

  .hero-text {
    left: 24px;
    width: calc(100% - 48px);
    max-width: 100%;
    margin: 0 !important;
    text-align: left !important;
    transform: translateY(-50%) !important;
  }

  .hero-text h1 {
    font-size: 44px;
    margin-bottom: 28px;
    margin-left: 0;
    margin-right: 0;
    text-align: left !important;
  }

  .hero-text h1 > span {
    text-align: left !important;
  }

  .hero-text .lead,
  .hero-text .hours {
    margin-left: 0;
    margin-right: 0;
    text-align: left;
  }

  .lead { font-size: 17px; }
  .hours { margin-bottom: 32px; }

  .hero-ctas {
    justify-content: flex-start;
    flex-direction: column;
    align-items: stretch;
    gap: 12px;
    margin-top: 24px !important;
  }

  .btn {
    width: 100%;
    padding-left: 20px !important;
    padding-right: 20px !important;
  }
}

@media (max-width: 639px) {
  .hero-container {
    padding: 0 16px !important;
  }

  .hero-text {
    left: 16px;
    width: calc(100% - 32px);
  }
}

@media (max-width: 480px) {
  .hero-container { padding: 0 16px !important; }
  .hero-text {
    left: 16px;
    width: calc(100% - 32px);
  }
  .lead { font-size: 16px; }
  .hero-image-circle {
    width: 100%;
    height: 100%;
    margin: 0;
  }
}
</style>
