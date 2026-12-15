<template>
  <div id="app-root" class="bg-black min-h-screen">
      <GlobalAudioPlayer /> 
      
      <router-view v-slot="{ Component }">
        <transition name="fade" mode="out-in">
          <component :is="Component" />
        </transition>
      </router-view>
  </div>
</template>

<script setup>
import GlobalAudioPlayer from './components/GlobalAudioPlayer.vue';
</script>

<style>
/* Затемнение для SPA */
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.8s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>