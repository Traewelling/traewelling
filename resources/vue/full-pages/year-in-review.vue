<script setup lang="ts">
import { ChevronDown, Minus, TrendingDown, TrendingUp } from '@lucide/vue';
import { trans, transChoice } from 'laravel-vue-i18n';
import { useYearInReview } from '../../js/year-in-review/useYearInReview';
import YearInReviewRouteMap from '../components/Map/YearInReviewRouteMap.vue';

const {
    contributeLinks,
    credits,
    associationUrl,
    loading,
    error,
    container,
    minutesSection,
    isPastHero,
    isLastSection,
    animatedMinutes,
    travelDaysText,
    year,
    reviewedPeriod,
    userName,
    activeUsers,
    summary,
    formatNumber,
    formatHours,
    formatTrips,
    formatDay,
    formatDate,
    calculateDelay,
    scrollToNext,
    helloText,
    yearStats,
    earthCircumference,
    vaticanMultiplier,
    rhythmTiles,
    topCategories,
    topCategoryCount,
    topOperators,
    topOperatorDuration,
    mostTimeText,
    topLines,
    wikidataIdOf,
    topStations,
    topStationCount,
    punctualPercent,
    recordCards,
    mostDelayedStatus,
    mostDelayedTrip,
    mostLikedStatuses,
    operatorsWithoutWikidata,
    routeMapEntries,
} = useYearInReview();
</script>

<template>
    <div
        ref="container"
        class="relative h-dvh snap-y snap-mandatory overflow-y-scroll scroll-smooth bg-base-300 text-center text-white *:relative *:flex *:min-h-dvh *:snap-start *:flex-col *:items-center *:justify-center *:overflow-hidden *:px-6 *:pt-16 *:pb-24 *:wrap-break-word md:*:px-8"
    >
        <section v-if="loading">
            <div class="animate-bounce text-6xl">🚂</div>
            <p class="mt-4 text-xl text-white/80">{{ trans('menu.loading') }}</p>
        </section>

        <section v-else-if="error">
            <div class="mb-4 text-6xl">⚠️</div>
            <h1 class="mb-8 text-2xl font-bold text-white/80">{{ trans('year-review.error') }}</h1>
            <a href="/login" class="btn rounded-full btn-primary">{{ trans('user.login') }}</a>
        </section>

        <template v-else>
            <section class="bg-primary-surface">
                <span class="mb-8 rounded-full bg-white/15 px-6 py-2 text-xl font-semibold">{{ year }}</span>
                <h1 class="mb-4 text-[clamp(2.5rem,8vw,5rem)] leading-tight font-bold">
                    Träwelling {{ trans('year-review') }}
                </h1>
                <p class="mb-12 text-xl text-white/90">{{ trans('year-review.subtitle') }}</p>
                <button class="btn btn-lg rounded-full border-none bg-white text-primary" @click="scrollToNext">
                    {{ trans('year-review.open') }}
                </button>
            </section>

            <section>
                <h1 class="text-[clamp(2rem,6vw,4rem)] leading-tight font-bold">
                    {{ helloText[0] }}<span class="text-primary-link">{{ userName }}</span
                    >{{ helloText[1] }}
                </h1>
                <p class="mt-4 max-w-xl text-2xl text-white/90">
                    {{ trans('year-review.welcome', { year: String(year) }) }}
                </p>
            </section>

            <section v-if="activeUsers" class="bg-primary-surface">
                <h1 class="text-[clamp(4rem,12vw,8rem)] leading-none font-bold">{{ formatNumber(activeUsers) }}</h1>
                <p class="mt-4 max-w-xl text-2xl text-white/90">
                    {{ trans('year-review.community', { year: String(year) }) }}
                </p>
                <p class="mt-8 text-2xl font-bold">{{ trans('year-review.community-you') }}</p>
            </section>

            <section ref="minutesSection">
                <h1 class="text-[clamp(4rem,12vw,8rem)] leading-none font-bold text-primary-link">
                    {{ formatNumber(animatedMinutes) }}
                </h1>
                <p class="mt-4 max-w-xl text-2xl text-white/90">
                    {{ trans('year-review.minutes') }} {{ travelDaysText }}
                </p>
            </section>

            <section class="bg-primary-surface">
                <h1 class="mb-8 text-3xl font-bold md:text-5xl max-w-3xl">{{ trans('year-review.numbers') }}</h1>
                <div
                    class="grid w-full max-w-sm grid-cols-2 gap-3 md:flex md:max-w-none md:flex-wrap md:justify-center md:gap-6"
                >
                    <div
                        v-for="stat in yearStats"
                        :key="stat.key"
                        class="rounded-2xl bg-white/15 px-2 py-4 md:min-w-30 md:px-8 md:py-6"
                    >
                        <span class="block text-2xl font-bold md:text-3xl">{{ formatNumber(stat.value) }}</span>
                        <span class="text-sm text-white/80">{{ stat.label }}</span>
                        <span
                            v-if="stat.change !== null"
                            class="mx-auto mt-2 flex w-fit items-center gap-1 rounded-full bg-black/20 px-2.5 py-0.5 text-sm font-semibold"
                        >
                            <TrendingUp
                                v-if="stat.change > 0"
                                :size="16"
                                :class="stat.isImprovement ? 'text-green-300' : 'text-red-300'"
                            />
                            <TrendingDown
                                v-else-if="stat.change < 0"
                                :size="16"
                                :class="stat.isImprovement ? 'text-green-300' : 'text-red-300'"
                            />
                            <Minus v-else :size="16" />
                            {{ stat.change > 0 ? '+' : '' }}{{ formatNumber(stat.change) }} %
                        </span>
                    </div>
                </div>
                <p v-if="reviewedPeriod" class="mt-5 text-xs text-white/80">
                    {{
                        trans('year-review.period', {
                            from: formatDay(reviewedPeriod.from),
                            until: formatDay(reviewedPeriod.until),
                        })
                    }}
                    <template v-if="yearStats.some((stat) => stat.change !== null)">
                        <br />
                        {{
                            trans('year-review.previous-period', {
                                from: formatDay(reviewedPeriod.previousFrom),
                                until: formatDay(reviewedPeriod.previousUntil),
                            })
                        }}
                    </template>
                </p>
            </section>

            <section>
                <div class="grid w-full max-w-4xl grid-cols-1 gap-8 md:grid-cols-2 md:gap-12">
                    <div>
                        <div class="mb-4 animate-[spin_20s_linear_infinite] text-6xl md:mb-8 md:text-8xl">🌍</div>
                        <p class="mb-4 text-xl text-white/80">{{ trans('year-review.comparison') }}</p>
                        <h1 class="text-[clamp(2.5rem,8vw,4.5rem)] font-bold text-primary-link">
                            {{ earthCircumference }}x
                        </h1>
                        <p class="mt-4 text-xl text-white/80">{{ trans('year-review.earth') }}</p>
                    </div>
                    <div>
                        <div class="relative mx-auto mb-4 flex size-20 items-center justify-center md:mb-8 md:size-32">
                            <span class="text-6xl md:text-7xl">🇻🇦</span>
                            <span class="absolute bottom-0 animate-shuttle text-2xl">🚂</span>
                        </div>
                        <p class="mb-4 text-xl text-white/80">{{ trans('year-review.comparison') }}</p>
                        <h1 class="text-[clamp(2.5rem,8vw,4.5rem)] font-bold text-primary-link">
                            {{ vaticanMultiplier }}x
                        </h1>
                        <p class="mt-4 text-xl text-white/80">{{ trans('year-review.vatican') }}</p>
                        <p class="mt-4 text-sm text-white/70">{{ trans('year-review.vatican-length') }}</p>
                    </div>
                </div>
            </section>

            <section>
                <h1 class="mb-8 text-3xl font-bold md:text-5xl">{{ trans('year-review.rhythm') }}</h1>
                <div class="grid w-full max-w-xl grid-cols-1 gap-3 sm:grid-cols-2 md:gap-6">
                    <div v-for="tile in rhythmTiles" :key="tile.key" class="rounded-2xl bg-base-100 p-4 md:p-6">
                        <span class="block text-[clamp(1.5rem,5vw,2.5rem)] font-bold text-primary-link">
                            {{ tile.value }}
                        </span>
                        <span class="mt-1 block text-white/80">{{ tile.label }}</span>
                        <span v-if="tile.note" class="mt-1 block text-sm text-white/70">{{ tile.note }}</span>
                    </div>
                </div>
            </section>

            <section v-if="topCategories.length">
                <h1 class="mb-8 text-3xl font-bold md:text-5xl">{{ trans('year-review.modes') }}</h1>
                <ul class="flex w-full max-w-xl flex-col gap-5 text-left">
                    <li v-for="category in topCategories" :key="category.name">
                        <div class="mb-1.5 flex justify-between gap-4">
                            <span>{{ trans(`transport_types.${category.name}`) }}</span>
                            <span class="whitespace-nowrap">{{ formatTrips(category.count) }}</span>
                        </div>
                        <progress
                            class="progress h-3 progress-primary"
                            :value="category.count"
                            :max="topCategoryCount"
                        />
                    </li>
                </ul>
            </section>

            <section v-if="summary?.totalOperators">
                <div class="w-full max-w-xl">
                    <h1 class="text-[clamp(4rem,12vw,8rem)] leading-none font-bold text-primary-link">
                        {{ formatNumber(summary.totalOperators) }}
                    </h1>
                    <p class="mt-4 text-2xl text-white/90">{{ trans('stats.companies') }}</p>
                    <p v-if="topOperators.length" class="mt-8 text-xl">
                        {{ mostTimeText[0] }}<strong>{{ topOperators[0].name }}</strong
                        >{{ mostTimeText[1] }}
                    </p>
                    <ol v-if="topOperators.length" class="mt-6 flex flex-col gap-5 text-left">
                        <li
                            v-for="(operator, index) in topOperators"
                            :key="operator.operatorId"
                            class="flex items-start gap-4"
                        >
                            <span
                                class="flex size-9 shrink-0 items-center justify-center rounded-full font-bold"
                                :class="index ? 'bg-base-100' : 'bg-primary'"
                            >
                                {{ index + 1 }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="mb-1.5 flex justify-between gap-4">
                                    <a
                                        v-if="operator.wikidataId"
                                        :href="`https://www.wikidata.org/wiki/${operator.wikidataId}`"
                                        class="font-semibold underline"
                                        target="_blank"
                                        rel="noopener"
                                    >
                                        {{ operator.name }}
                                    </a>
                                    <span v-else class="font-semibold">{{ operator.name }}</span>
                                    <span class="whitespace-nowrap">
                                        {{ formatHours(operator.durationMinutes) }} {{ trans('time.hours') }}
                                    </span>
                                </div>
                                <progress
                                    class="progress h-3 progress-primary"
                                    :value="operator.durationMinutes"
                                    :max="topOperatorDuration"
                                />
                                <p class="mt-1.5 text-sm text-white/70">
                                    {{ formatTrips(operator.count) }}, {{ formatNumber(operator.distanceKm) }} km
                                </p>
                            </div>
                        </li>
                    </ol>
                </div>
            </section>

            <section v-if="topLines.length" class="bg-primary-surface">
                <div class="w-full max-w-xl">
                    <h1 class="mb-4 text-3xl font-bold md:text-5xl">{{ trans('year-review.lines') }}</h1>
                    <p class="mb-8 text-xl text-white/90">{{ trans('year-review.lines-subtitle') }}</p>
                    <ol class="flex flex-col gap-4">
                        <li
                            v-for="line in topLines"
                            :key="`${line.operator?.uuid}-${line.linename}-${line.number}`"
                            class="flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-white/15 px-6 py-4"
                        >
                            <div class="flex flex-col items-start text-left">
                                <span class="text-xl font-semibold">{{ line.linename }}</span>
                                <template v-if="line.operator">
                                    <a
                                        v-if="wikidataIdOf(line.operator)"
                                        :href="`https://www.wikidata.org/wiki/${wikidataIdOf(line.operator)}`"
                                        class="text-sm text-white/90 underline"
                                        target="_blank"
                                        rel="noopener"
                                    >
                                        {{ line.operator.name }}
                                    </a>
                                    <span v-else class="text-sm text-white/90">{{ line.operator.name }}</span>
                                </template>
                            </div>
                            <span class="text-white/90">{{ formatTrips(line.count) }}</span>
                        </li>
                    </ol>
                </div>
            </section>

            <section v-if="summary?.totalStations">
                <div class="w-full max-w-xl">
                    <h1 class="text-[clamp(4rem,12vw,8rem)] leading-none font-bold text-primary-link">
                        {{ formatNumber(summary.totalStations) }}
                    </h1>
                    <p class="mt-4 text-2xl text-white/90">{{ trans('trip_creation.form.stations') }}</p>
                    <template v-if="topStations.length">
                        <p class="mt-8 text-xl">{{ trans('year-review.stations-top') }}</p>
                        <ol class="mt-6 flex flex-col gap-5 text-left">
                            <li
                                v-for="(station, index) in topStations"
                                :key="station.station_id"
                                class="flex items-start gap-4"
                            >
                                <span
                                    class="flex size-9 shrink-0 items-center justify-center rounded-full font-bold"
                                    :class="index ? 'bg-base-100' : 'bg-primary'"
                                >
                                    {{ index + 1 }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="mb-1.5 flex justify-between gap-4">
                                        <span class="font-semibold">{{ station.name }}</span>
                                        <span class="whitespace-nowrap">{{ formatNumber(station.count) }}×</span>
                                    </div>
                                    <progress
                                        class="progress h-3 progress-primary"
                                        :value="station.count"
                                        :max="topStationCount"
                                    />
                                </div>
                            </li>
                        </ol>
                    </template>
                </div>
            </section>

            <section v-if="routeMapEntries.length">
                <h1 class="mb-8 text-3xl font-bold md:text-5xl">{{ trans('year-review.route-map') }}</h1>
                <div class="h-[60dvh] w-full max-w-4xl overflow-hidden rounded-2xl">
                    <YearInReviewRouteMap :entries="routeMapEntries" />
                </div>
            </section>

            <section v-if="recordCards.length">
                <h1 class="mb-8 text-3xl font-bold md:text-5xl">{{ trans('year-review.records') }}</h1>
                <p v-if="punctualPercent !== null" class="-mt-4 mb-8 text-xl text-white/90">
                    {{ trans('year-review.punctual', { percent: formatNumber(punctualPercent) }) }}
                </p>
                <ul class="w-full max-w-2xl divide-y divide-white/10 text-left">
                    <li
                        v-for="card in recordCards"
                        :key="card.key"
                        class="grid grid-cols-[minmax(0,1fr)_auto] items-baseline gap-x-4 py-3"
                    >
                        <span class="font-semibold">{{ card.label }}</span>
                        <span class="text-xl font-bold whitespace-nowrap">{{ card.value }}</span>
                        <a
                            :href="card.url"
                            class="col-span-full mt-0.5 text-sm text-white/70 underline"
                            target="_blank"
                            rel="noopener"
                        >
                            {{ card.details }}
                        </a>
                    </li>
                </ul>
                <p v-if="punctualPercent !== null" class="mt-8 max-w-2xl text-sm text-white/70">
                    {{ trans('year-review.punctual-note') }}
                </p>
            </section>

            <section v-if="mostDelayedTrip" class="bg-primary-surface">
                <div class="max-w-lg">
                    <h1 class="text-[clamp(4rem,12vw,8rem)] leading-none font-bold">
                        +{{ calculateDelay(mostDelayedTrip)
                        }}<span class="ml-1 text-[0.35em]">{{ trans('time.minutes.short') }}</span>
                    </h1>
                    <p class="mt-4 max-w-xl text-2xl text-white/90">{{ trans('stats.most-delayed-ride') }}</p>
                    <p class="mt-8 text-sm text-white/80">
                        {{
                            formatDate(mostDelayedTrip.origin.departureReal ?? mostDelayedTrip.origin.departurePlanned)
                        }}
                    </p>
                    <h2 class="my-2 text-2xl font-bold">{{ mostDelayedTrip.lineName }}</h2>
                    <p class="text-lg">
                        {{ mostDelayedTrip.origin.station?.name }} → {{ mostDelayedTrip.destination.station?.name }}
                    </p>
                    <p v-if="!mostDelayedTrip.manualArrival" class="mt-10 text-sm text-white/80">
                        {{ trans('year-review.delay-wrong') }}
                        <a :href="`/status/${mostDelayedStatus?.uuid}`" class="font-semibold text-white underline">
                            {{ trans('year-review.delay-fix') }}
                        </a>
                    </p>
                </div>
            </section>

            <section v-if="mostLikedStatuses.length">
                <div class="w-full max-w-xl">
                    <h1 class="mb-8 text-3xl font-bold md:text-5xl">{{ trans('year-review.most-liked') }}</h1>
                    <ul class="flex flex-col gap-3">
                        <li v-for="status in mostLikedStatuses" :key="status.id">
                            <a
                                :href="`/status/${status.uuid}`"
                                class="flex flex-wrap items-center justify-center gap-2 rounded-2xl bg-base-100 px-6 py-3 hover:underline"
                                target="_blank"
                                rel="noopener"
                            >
                                <span class="font-semibold">
                                    ❤️
                                    {{
                                        transChoice('stats.likes', status.likes, { count: formatNumber(status.likes) })
                                    }}
                                </span>
                                <span class="font-semibold">{{ status.checkin.lineName }}</span>
                                <span>
                                    {{ status.checkin.origin.station?.name }} →
                                    {{ status.checkin.destination.station?.name }}
                                </span>
                            </a>
                        </li>
                    </ul>
                </div>
            </section>

            <section class="bg-primary-surface">
                <h1 class="text-[clamp(2rem,6vw,4rem)] leading-tight font-bold">{{ trans('year-review.outro') }}</h1>
                <p class="mt-4 max-w-xl text-2xl text-white/90">{{ trans('year-review.outro-text') }}</p>
            </section>

            <section>
                <div class="max-w-2xl">
                    <h1 class="mb-4 text-3xl font-bold md:text-5xl">{{ trans('year-review.contribute') }}</h1>
                    <p class="mb-6 text-lg/relaxed text-white/90">{{ trans('year-review.contribute-text') }}</p>
                    <p v-if="summary?.totalOperators" class="mb-6 text-lg/relaxed text-white/90">
                        <template v-if="summary.totalOperatorsWithoutWikidata">
                            {{
                                trans('year-review.wikidata-missing', {
                                    missing: formatNumber(summary.totalOperatorsWithoutWikidata),
                                    total: formatNumber(summary.totalOperators),
                                })
                            }}
                            <template v-if="operatorsWithoutWikidata.length">
                                {{ trans('generic.for-example') }} {{ operatorsWithoutWikidata.join(', ') }}.
                            </template>
                        </template>
                        {{ trans('year-review.wikidata-maintain') }}
                    </p>
                    <div class="flex flex-wrap justify-center gap-4">
                        <a
                            v-for="link in contributeLinks"
                            :key="link.url"
                            :href="link.url"
                            class="btn rounded-full btn-primary"
                            target="_blank"
                            rel="noopener"
                        >
                            {{ trans(link.label) }}
                        </a>
                        <button type="button" class="btn rounded-full border-none bg-white/10 text-white/70" disabled>
                            {{ trans('year-review.contribute-lines') }}
                            <span class="text-xs">({{ trans('generic.guide-coming') }})</span>
                        </button>
                    </div>
                </div>
            </section>

            <section class="bg-primary-surface">
                <div class="max-w-2xl">
                    <img
                        src="/images/association/logo_text_weiss.svg"
                        alt="Träwelling e. V."
                        class="mx-auto mb-10 h-16 md:h-20"
                    />
                    <h1 class="mb-4 text-3xl font-bold md:text-5xl">{{ trans('year-review.association') }}</h1>
                    <p class="mb-6 text-lg/relaxed text-white/90">{{ trans('year-review.association-text') }}</p>
                    <a
                        :href="associationUrl"
                        class="btn rounded-full border-none bg-white text-primary"
                        target="_blank"
                        rel="noopener"
                    >
                        {{ trans('welcome.hero.community.link') }}
                    </a>
                </div>
            </section>

            <section>
                <div class="w-full max-w-xl">
                    <h1 class="mb-4 text-3xl font-bold md:text-5xl">{{ trans('year-review.credits') }}</h1>
                    <p class="mb-8 text-lg/relaxed text-white/90">{{ trans('year-review.credits-text') }}</p>
                    <ul class="flex flex-col gap-4">
                        <li v-for="credit in credits" :key="credit.url" class="rounded-2xl bg-base-100 px-6 py-4">
                            <a
                                :href="credit.url"
                                class="text-xl font-semibold underline"
                                target="_blank"
                                rel="noopener"
                            >
                                {{ credit.name }}
                            </a>
                            <p class="text-white/80">{{ trans(credit.description) }}</p>
                        </li>
                    </ul>
                </div>
            </section>

            <section class="bg-primary-surface">
                <img src="/images/icons/logo.svg" alt="Träwelling" class="mb-10 size-32 rounded-[22%] md:size-40" />
                <h1 class="max-w-3xl text-[clamp(2rem,6vw,4rem)] leading-tight font-bold">
                    {{ trans('year-review.thanks', { year: String(year) }) }}
                </h1>
                <p class="mt-4 max-w-xl text-2xl text-white/90">{{ trans('year-review.thanks-subtitle') }} ❤️</p>
            </section>
        </template>
    </div>
    <a
        v-if="!loading && !error"
        href="/"
        class="fixed inset-x-0 top-4 mx-auto flex w-fit items-center gap-2 font-bold text-white/80 transition-[opacity,visibility] md:top-6"
        :class="{ 'invisible opacity-0': !isPastHero }"
    >
        <img src="/images/icons/logo.svg" alt="" class="size-6" />
        traewelling.de | {{ trans('year-review') }} {{ year }}
    </a>
    <button
        v-if="!loading && !error"
        :aria-label="trans('next')"
        class="fixed inset-x-0 bottom-6 mx-auto w-fit animate-bounce cursor-pointer rounded-full bg-black/20 p-2 text-white/80 transition-[opacity,visibility]"
        :class="{ 'invisible opacity-0': isLastSection }"
        @click="scrollToNext"
    >
        <ChevronDown :size="32" />
    </button>
</template>
