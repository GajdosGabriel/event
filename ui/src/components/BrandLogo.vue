<template>
  <!-- Logo verejnej časti: nápis „tixio" s tyrkysovou bodkou nad „i" (preto
       bezbodkové „ı" a vlastná bodka). Farbu písma dedí z rodiča, takže sedí
       v tmavej hlavičke aj na svetlom podklade. -->
  <span class="inline-block text-2xl font-extrabold leading-none tracking-tight">
    <span class="sr-only">tixio</span>
    <span aria-hidden="true">t<span class="dotted-i">ı</span>xio</span>
  </span>
</template>

<style scoped>
.dotted-i {
  position: relative;
}

.dotted-i::after {
  content: '';
  position: absolute;
  top: 0.08em;
  left: 50%;
  width: 0.22em;
  height: 0.22em;
  border-radius: 50%;
  background: #22d3ee;
  transform: translateX(-50%);
}
</style>
