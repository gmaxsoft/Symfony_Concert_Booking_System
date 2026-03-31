<script setup>
</script>

<template>
  <v-app>
    <v-app-bar color="primary" density="comfortable" flat>
      <v-app-bar-title>Concert Booking</v-app-bar-title>
    </v-app-bar>
    <v-main>
      <v-container class="py-8" max-width="900">
        <router-view />
      </v-container>
    </v-main>
  </v-app>
</template>
