import { trans } from 'laravel-vue-i18n';
import { Notyf } from 'notyf';
import { computed, inject, onMounted, ref, type Ref } from 'vue';
import { Api, type PrivacyPolicy } from '../../types/Api.gen';

export function usePrivacyPolicy(isLoggedIn: Ref<boolean>) {
    const api = new Api({ baseUrl: window.location.origin + '/api' });
    const locale = document.documentElement.lang ?? 'en';
    const notyf = inject('notyf') as Notyf;

    const loading = ref(true);
    const policy = ref<PrivacyPolicy | null>(null);
    const loadingAccept = ref(false);

    function formatDate(isoString: string): string {
        return new Date(isoString).toLocaleDateString(locale, {
            year: 'numeric',
            month: 'long',
            day: 'numeric',
        });
    }

    function localizedText(texts?: { de?: string; en?: string } | null): string {
        return (locale.startsWith('de') ? texts?.de : texts?.en) ?? '';
    }

    const upcomingPolicy = computed(() => policy.value?.upcoming ?? null);
    const upcomingValidFrom = computed(() => upcomingPolicy.value?.validFrom ?? null);
    const upcomingPolicyMarkdown = computed(() => localizedText(upcomingPolicy.value));

    const hasUserSigned = computed(() => !!policy.value?.acceptedAt);
    const policyChanged = computed(() => !hasUserSigned.value && !!policy.value?.hasOldAcceptance);

    const showUpcoming = computed(
        () =>
            isLoggedIn.value &&
            hasUserSigned.value &&
            upcomingPolicy.value !== null &&
            !upcomingPolicy.value.acceptedAt,
    );

    const showActions = computed(() => isLoggedIn.value && (!hasUserSigned.value || showUpcoming.value));

    const displayedPolicy = computed(() => (showUpcoming.value ? upcomingPolicy.value : policy.value));
    const policyMarkdown = computed(() => localizedText(displayedPolicy.value));

    onMounted(async () => {
        const policyResponse = await api.privacyPolicies.getCurrentPrivacyPolicy();

        if (policyResponse.ok) {
            policy.value = policyResponse.data.data;
        }

        loading.value = false;
    });

    async function acceptPolicy(): Promise<void> {
        if (!displayedPolicy.value?.id) {
            return;
        }
        loadingAccept.value = true;
        try {
            const response = await api.privacyPolicies.acceptPrivacyPolicy(displayedPolicy.value.id);
            if (response.ok) {
                window.location.href = '/dashboard';
            } else {
                notyf.error(trans('settings.something-wrong'));
            }
        } catch {
            notyf.error(trans('settings.something-wrong'));
        } finally {
            loadingAccept.value = false;
        }
    }

    return {
        loading,
        policyMarkdown,
        upcomingPolicyMarkdown,
        upcomingValidFrom,
        policyChanged,
        hasUserSigned,
        showUpcoming,
        showActions,
        loadingAccept,
        formatDate,
        acceptPolicy,
    };
}
