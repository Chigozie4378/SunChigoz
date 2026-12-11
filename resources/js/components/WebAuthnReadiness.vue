<script setup lang="ts">
import { ref } from 'vue';

const result = ref('Not checked');
const busy = ref(false);
async function check() {
  busy.value = true;
  try {
    if (!window.isSecureContext || typeof PublicKeyCredential === 'undefined') {
      result.value = 'WebAuthn is unavailable in this browser or origin.';
    } else if (typeof PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable !== 'function') {
      result.value = 'WebAuthn is available; platform authenticator capability is unknown.';
    } else {
      const available = await PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable();
      result.value = available
        ? 'A user-verifying platform authenticator is available. Registration and sign-in remain untested.'
        : 'No platform authenticator detected. An external security key may still work.';
    }
  } catch {
    result.value = 'Browser capability could not be determined.';
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <div class="scz-readiness">
    <button type="button" :disabled="busy" @click="check">Check WebAuthn capability</button>
    <p role="status">{{ result }}</p>
  </div>
</template>
