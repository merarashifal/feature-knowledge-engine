"""Idempotent baseline seeder for instant testing & curated spiritual/cultural Knowledge Graph."""

from typing import Any, Dict, List

from sqlalchemy import select
from sqlalchemy.ext.asyncio import AsyncSession

from app.core.ai import embed_text, entity_to_corpus_text
from app.db.models import Country, District, Entity, EntityRelation, Place, PlaceAlias, State


async def _get_or_create_country(db: AsyncSession, data: Dict[str, Any]) -> Country:
    existing = (await db.execute(select(Country).where(Country.iso2 == data["iso2"]))).scalar_one_or_none()
    if existing:
        return existing
    obj = Country(**data)
    db.add(obj)
    await db.flush()
    return obj


async def _get_or_create_state(db: AsyncSession, data: Dict[str, Any]) -> State:
    existing = (await db.execute(select(State).where(State.admin1_key == data["admin1_key"]))).scalar_one_or_none()
    if existing:
        return existing
    obj = State(**data)
    db.add(obj)
    await db.flush()
    return obj


async def _get_or_create_district(db: AsyncSession, data: Dict[str, Any]) -> District:
    existing = (await db.execute(select(District).where(District.admin2_key == data["admin2_key"]))).scalar_one_or_none()
    if existing:
        return existing
    obj = District(**data)
    db.add(obj)
    await db.flush()
    return obj


async def _get_or_create_place(db: AsyncSession, data: Dict[str, Any]) -> Place:
    existing = (
        await db.execute(select(Place).where(Place.geoname_id == data["geoname_id"]))
    ).scalar_one_or_none()
    if existing:
        return existing
    obj = Place(**data)
    db.add(obj)
    await db.flush()
    return obj


async def seed_baseline_data(db: AsyncSession) -> Dict[str, int]:
    """Seed major Indian Zilas/Talukas, global cities, vernacular aliases, and landmark touchpoints."""
    # 1. Countries (India + key international diaspora countries)
    countries_data = [
        {"iso2": "IN", "iso3": "IND", "name": "India", "official_name": "Republic of India", "capital": "New Delhi", "currency": "INR", "phone_code": "91", "latitude": 20.5937, "longitude": 78.9629},
        {"iso2": "US", "iso3": "USA", "name": "United States", "official_name": "United States of America", "capital": "Washington", "currency": "USD", "phone_code": "1", "latitude": 39.76, "longitude": -98.5},
        {"iso2": "GB", "iso3": "GBR", "name": "United Kingdom", "official_name": "United Kingdom", "capital": "London", "currency": "GBP", "phone_code": "44", "latitude": 54.758, "longitude": -2.695},
        {"iso2": "AE", "iso3": "ARE", "name": "United Arab Emirates", "official_name": "United Arab Emirates", "capital": "Abu Dhabi", "currency": "AED", "phone_code": "971", "latitude": 23.4241, "longitude": 53.8478},
        {"iso2": "CA", "iso3": "CAN", "name": "Canada", "official_name": "Canada", "capital": "Ottawa", "currency": "CAD", "phone_code": "1", "latitude": 60.108, "longitude": -113.642},
        {"iso2": "AU", "iso3": "AUS", "name": "Australia", "official_name": "Commonwealth of Australia", "capital": "Canberra", "currency": "AUD", "phone_code": "61", "latitude": -25.274, "longitude": 133.775},
        {"iso2": "NP", "iso3": "NPL", "name": "Nepal", "official_name": "Federal Democratic Republic of Nepal", "capital": "Kathmandu", "currency": "NPR", "phone_code": "977", "latitude": 28.3949, "longitude": 84.124},
        {"iso2": "SG", "iso3": "SGP", "name": "Singapore", "official_name": "Republic of Singapore", "capital": "Singapore", "currency": "SGD", "phone_code": "65", "latitude": 1.3521, "longitude": 103.8198},
    ]
    c_map: Dict[str, Country] = {}
    for cd in countries_data:
        c_map[cd["iso2"]] = await _get_or_create_country(db, cd)

    # 2. States
    states_data = [
        {"country_id": c_map["IN"].id, "name": "Uttar Pradesh", "code": "36", "admin1_key": "IN.36", "state_type": "state", "latitude": 26.8467, "longitude": 80.9462},
        {"country_id": c_map["IN"].id, "name": "Delhi", "code": "07", "admin1_key": "IN.07", "state_type": "union_territory", "latitude": 28.6519, "longitude": 77.2315},
        {"country_id": c_map["IN"].id, "name": "Maharashtra", "code": "16", "admin1_key": "IN.16", "state_type": "state", "latitude": 19.7515, "longitude": 75.7139},
        {"country_id": c_map["IN"].id, "name": "Karnataka", "code": "19", "admin1_key": "IN.19", "state_type": "state", "latitude": 15.3173, "longitude": 75.7139},
        {"country_id": c_map["IN"].id, "name": "Madhya Pradesh", "code": "35", "admin1_key": "IN.35", "state_type": "state", "latitude": 23.4733, "longitude": 77.9479},
        {"country_id": c_map["IN"].id, "name": "Uttarakhand", "code": "39", "admin1_key": "IN.39", "state_type": "state", "latitude": 30.0668, "longitude": 79.0193},
        {"country_id": c_map["IN"].id, "name": "Rajasthan", "code": "24", "admin1_key": "IN.24", "state_type": "state", "latitude": 27.0238, "longitude": 74.2179},
        {"country_id": c_map["US"].id, "name": "New York", "code": "NY", "admin1_key": "US.NY", "state_type": "state", "latitude": 40.7128, "longitude": -74.006},
        {"country_id": c_map["GB"].id, "name": "England", "code": "ENG", "admin1_key": "GB.ENG", "state_type": "country", "latitude": 51.5072, "longitude": -0.1276},
        {"country_id": c_map["AE"].id, "name": "Dubai", "code": "03", "admin1_key": "AE.03", "state_type": "emirate", "latitude": 25.2048, "longitude": 55.2708},
    ]
    s_map: Dict[str, State] = {}
    for sd in states_data:
        s_map[sd["admin1_key"]] = await _get_or_create_state(db, sd)

    # 3. Districts (Zilas)
    districts_data = [
        {"country_id": c_map["IN"].id, "state_id": s_map["IN.36"].id, "name": "Varanasi", "code": "197", "admin2_key": "IN.36.197", "headquarters": "Varanasi", "latitude": 25.3176, "longitude": 82.9739},
        {"country_id": c_map["IN"].id, "state_id": s_map["IN.36"].id, "name": "Meerut", "code": "138", "admin2_key": "IN.36.138", "headquarters": "Meerut", "latitude": 28.9845, "longitude": 77.7064},
        {"country_id": c_map["IN"].id, "state_id": s_map["IN.36"].id, "name": "Ayodhya", "code": "177", "admin2_key": "IN.36.177", "headquarters": "Ayodhya", "latitude": 26.7922, "longitude": 82.1998},
        {"country_id": c_map["IN"].id, "state_id": s_map["IN.36"].id, "name": "Lucknow", "code": "157", "admin2_key": "IN.36.157", "headquarters": "Lucknow", "latitude": 26.8467, "longitude": 80.9462},
        {"country_id": c_map["IN"].id, "state_id": s_map["IN.36"].id, "name": "Prayagraj", "code": "175", "admin2_key": "IN.36.175", "headquarters": "Prayagraj", "latitude": 25.4358, "longitude": 81.8463},
        {"country_id": c_map["IN"].id, "state_id": s_map["IN.36"].id, "name": "Mathura", "code": "145", "admin2_key": "IN.36.145", "headquarters": "Mathura", "latitude": 27.4924, "longitude": 77.6737},
        {"country_id": c_map["IN"].id, "state_id": s_map["IN.07"].id, "name": "Central Delhi", "code": "095", "admin2_key": "IN.07.095", "headquarters": "Daryaganj", "latitude": 28.6519, "longitude": 77.2315},
        {"country_id": c_map["IN"].id, "state_id": s_map["IN.16"].id, "name": "Mumbai", "code": "519", "admin2_key": "IN.16.519", "headquarters": "Mumbai", "latitude": 19.0760, "longitude": 72.8777},
        {"country_id": c_map["IN"].id, "state_id": s_map["IN.19"].id, "name": "Bengaluru Urban", "code": "572", "admin2_key": "IN.19.572", "headquarters": "Bengaluru", "latitude": 12.9716, "longitude": 77.5946},
        {"country_id": c_map["IN"].id, "state_id": s_map["IN.35"].id, "name": "Ujjain", "code": "435", "admin2_key": "IN.35.435", "headquarters": "Ujjain", "latitude": 23.1765, "longitude": 75.7885},
        {"country_id": c_map["IN"].id, "state_id": s_map["IN.39"].id, "name": "Haridwar", "code": "068", "admin2_key": "IN.39.068", "headquarters": "Haridwar", "latitude": 29.9457, "longitude": 78.1642},
        {"country_id": c_map["IN"].id, "state_id": s_map["IN.24"].id, "name": "Jaipur", "code": "110", "admin2_key": "IN.24.110", "headquarters": "Jaipur", "latitude": 26.9124, "longitude": 75.7873},
    ]
    d_map: Dict[str, District] = {}
    for dd in districts_data:
        d_map[dd["admin2_key"]] = await _get_or_create_district(db, dd)

    # 4. Places (India Capitals, Zila HQs, Talukas + Major International Cities)
    places_data = [
        {"geoname_id": 1253405, "country_id": c_map["IN"].id, "state_id": s_map["IN.36"].id, "district_id": d_map["IN.36.197"].id, "name": "Varanasi", "asciiname": "Varanasi", "slug": "varanasi", "place_type": "district_headquarters", "feature_class": "P", "feature_code": "PPLA2", "latitude": 25.3176, "longitude": 82.9739, "elevation": 80, "timezone": "Asia/Kolkata", "population": 1198491},
        {"geoname_id": 1273294, "country_id": c_map["IN"].id, "state_id": s_map["IN.07"].id, "district_id": d_map["IN.07.095"].id, "name": "Delhi", "asciiname": "Delhi", "slug": "delhi", "place_type": "national_capital", "feature_class": "P", "feature_code": "PPLC", "latitude": 28.6519, "longitude": 77.2315, "elevation": 216, "timezone": "Asia/Kolkata", "population": 16787941},
        {"geoname_id": 1263214, "country_id": c_map["IN"].id, "state_id": s_map["IN.36"].id, "district_id": d_map["IN.36.138"].id, "name": "Meerut", "asciiname": "Meerut", "slug": "meerut", "place_type": "district_headquarters", "feature_class": "P", "feature_code": "PPLA2", "latitude": 28.9845, "longitude": 77.7064, "elevation": 225, "timezone": "Asia/Kolkata", "population": 1305429},
        {"geoname_id": 1263360, "country_id": c_map["IN"].id, "state_id": s_map["IN.36"].id, "district_id": d_map["IN.36.138"].id, "name": "Mawana", "asciiname": "Mawana", "slug": "mawana", "place_type": "taluka_headquarters", "feature_class": "P", "feature_code": "PPLA3", "latitude": 29.1011, "longitude": 77.9197, "elevation": 221, "timezone": "Asia/Kolkata", "population": 81443},
        {"geoname_id": 1257229, "country_id": c_map["IN"].id, "state_id": s_map["IN.36"].id, "district_id": d_map["IN.36.138"].id, "name": "Sardhana", "asciiname": "Sardhana", "slug": "sardhana", "place_type": "taluka_headquarters", "feature_class": "P", "feature_code": "PPLA3", "latitude": 29.1462, "longitude": 77.6152, "elevation": 226, "timezone": "Asia/Kolkata", "population": 58252},
        {"geoname_id": 1278149, "country_id": c_map["IN"].id, "state_id": s_map["IN.36"].id, "district_id": d_map["IN.36.177"].id, "name": "Ayodhya", "asciiname": "Ayodhya", "slug": "ayodhya", "place_type": "district_headquarters", "feature_class": "P", "feature_code": "PPLA2", "latitude": 26.7922, "longitude": 82.1998, "elevation": 93, "timezone": "Asia/Kolkata", "population": 256624},
        {"geoname_id": 1264733, "country_id": c_map["IN"].id, "state_id": s_map["IN.36"].id, "district_id": d_map["IN.36.157"].id, "name": "Lucknow", "asciiname": "Lucknow", "slug": "lucknow", "place_type": "state_capital", "feature_class": "P", "feature_code": "PPLA", "latitude": 26.8467, "longitude": 80.9462, "elevation": 123, "timezone": "Asia/Kolkata", "population": 2817105},
        {"geoname_id": 1278994, "country_id": c_map["IN"].id, "state_id": s_map["IN.36"].id, "district_id": d_map["IN.36.175"].id, "name": "Prayagraj", "asciiname": "Prayagraj", "slug": "prayagraj", "place_type": "district_headquarters", "feature_class": "P", "feature_code": "PPLA2", "latitude": 25.4358, "longitude": 81.8463, "elevation": 98, "timezone": "Asia/Kolkata", "population": 1112544},
        {"geoname_id": 1263364, "country_id": c_map["IN"].id, "state_id": s_map["IN.36"].id, "district_id": d_map["IN.36.145"].id, "name": "Mathura", "asciiname": "Mathura", "slug": "mathura", "place_type": "district_headquarters", "feature_class": "P", "feature_code": "PPLA2", "latitude": 27.4924, "longitude": 77.6737, "elevation": 174, "timezone": "Asia/Kolkata", "population": 441894},
        {"geoname_id": 1275339, "country_id": c_map["IN"].id, "state_id": s_map["IN.16"].id, "district_id": d_map["IN.16.519"].id, "name": "Mumbai", "asciiname": "Mumbai", "slug": "mumbai", "place_type": "state_capital", "feature_class": "P", "feature_code": "PPLA", "latitude": 19.0760, "longitude": 72.8777, "elevation": 14, "timezone": "Asia/Kolkata", "population": 12442373},
        {"geoname_id": 1277333, "country_id": c_map["IN"].id, "state_id": s_map["IN.19"].id, "district_id": d_map["IN.19.572"].id, "name": "Bengaluru", "asciiname": "Bengaluru", "slug": "bengaluru", "place_type": "state_capital", "feature_class": "P", "feature_code": "PPLA", "latitude": 12.9716, "longitude": 77.5946, "elevation": 920, "timezone": "Asia/Kolkata", "population": 8443675},
        {"geoname_id": 1253914, "country_id": c_map["IN"].id, "state_id": s_map["IN.35"].id, "district_id": d_map["IN.35.435"].id, "name": "Ujjain", "asciiname": "Ujjain", "slug": "ujjain", "place_type": "district_headquarters", "feature_class": "P", "feature_code": "PPLA2", "latitude": 23.1765, "longitude": 75.7885, "elevation": 491, "timezone": "Asia/Kolkata", "population": 515215},
        {"geoname_id": 1270351, "country_id": c_map["IN"].id, "state_id": s_map["IN.39"].id, "district_id": d_map["IN.39.068"].id, "name": "Haridwar", "asciiname": "Haridwar", "slug": "haridwar", "place_type": "district_headquarters", "feature_class": "P", "feature_code": "PPLA2", "latitude": 29.9457, "longitude": 78.1642, "elevation": 314, "timezone": "Asia/Kolkata", "population": 228832},
        {"geoname_id": 1269515, "country_id": c_map["IN"].id, "state_id": s_map["IN.24"].id, "district_id": d_map["IN.24.110"].id, "name": "Jaipur", "asciiname": "Jaipur", "slug": "jaipur", "place_type": "state_capital", "feature_class": "P", "feature_code": "PPLA", "latitude": 26.9124, "longitude": 75.7873, "elevation": 431, "timezone": "Asia/Kolkata", "population": 3046163},
        # International Cities for ZodiacBee / NRI Horoscopes
        {"geoname_id": 5128581, "country_id": c_map["US"].id, "state_id": s_map["US.NY"].id, "district_id": None, "name": "New York City", "asciiname": "New York City", "slug": "new-york-city", "place_type": "city", "feature_class": "P", "feature_code": "PPL", "latitude": 40.71427, "longitude": -74.00597, "elevation": 10, "timezone": "America/New_York", "population": 8804190},
        {"geoname_id": 2643743, "country_id": c_map["GB"].id, "state_id": s_map["GB.ENG"].id, "district_id": None, "name": "London", "asciiname": "London", "slug": "london", "place_type": "national_capital", "feature_class": "P", "feature_code": "PPLC", "latitude": 51.50853, "longitude": -0.12574, "elevation": 25, "timezone": "Europe/London", "population": 8961989},
        {"geoname_id": 292223, "country_id": c_map["AE"].id, "state_id": s_map["AE.03"].id, "district_id": None, "name": "Dubai", "asciiname": "Dubai", "slug": "dubai", "place_type": "state_capital", "feature_class": "P", "feature_code": "PPLA", "latitude": 25.07725, "longitude": 55.30927, "elevation": 5, "timezone": "Asia/Dubai", "population": 2956587},
        {"geoname_id": 6167865, "country_id": c_map["CA"].id, "state_id": None, "district_id": None, "name": "Toronto", "asciiname": "Toronto", "slug": "toronto", "place_type": "city", "feature_class": "P", "feature_code": "PPLA", "latitude": 43.70011, "longitude": -79.4163, "elevation": 76, "timezone": "America/Toronto", "population": 2600000},
        {"geoname_id": 2147714, "country_id": c_map["AU"].id, "state_id": None, "district_id": None, "name": "Sydney", "asciiname": "Sydney", "slug": "sydney", "place_type": "city", "feature_class": "P", "feature_code": "PPLA", "latitude": -33.86785, "longitude": 151.20732, "elevation": 19, "timezone": "Australia/Sydney", "population": 4627345},
    ]
    p_map: Dict[str, Place] = {}
    for pd in places_data:
        p_map[pd["name"]] = await _get_or_create_place(db, pd)

    # 5. Vernacular Aliases
    aliases_data = [
        (p_map["Varanasi"].id, "hi", "वाराणसी", True, False),
        (p_map["Varanasi"].id, "hi", "काशी", True, False),
        (p_map["Varanasi"].id, "hi", "बनारस", False, False),
        (p_map["Varanasi"].id, "en", "Kashi", True, False),
        (p_map["Varanasi"].id, "en", "Benares", False, True),
        (p_map["Delhi"].id, "hi", "दिल्ली", True, False),
        (p_map["Delhi"].id, "en", "Dilli", True, False),
        (p_map["Delhi"].id, "en", "New Delhi", False, False),
        (p_map["Meerut"].id, "hi", "मेरठ", True, False),
        (p_map["Meerut"].id, "sa", "मयासुर", False, True),
        (p_map["Ayodhya"].id, "hi", "अयोध्या", True, False),
        (p_map["Prayagraj"].id, "en", "Allahabad", False, True),
        (p_map["Prayagraj"].id, "hi", "प्रयागराज", True, False),
        (p_map["Bengaluru"].id, "en", "Bangalore", False, True),
    ]
    for pid, lang, alias_text, pref, hist in aliases_data:
        exists = (
            await db.execute(
                select(PlaceAlias).where(
                    PlaceAlias.place_id == pid,
                    PlaceAlias.language_code == lang,
                    PlaceAlias.alias == alias_text,
                )
            )
        ).scalar_one_or_none()
        if not exists:
            db.add(
                PlaceAlias(
                    place_id=pid,
                    language_code=lang,
                    alias=alias_text,
                    is_preferred=pref,
                    is_historic=hist,
                )
            )

    # 6. Curated Landmark Touchpoints (Zero Commercial Noise)
    entities_data = [
        {
            "entity_type": "temple",
            "name": "Kashi Vishwanath Temple",
            "slug": "kashi-vishwanath-temple",
            "place_id": p_map["Varanasi"].id,
            "latitude": 25.3109,
            "longitude": 83.0107,
            "description": "Paramount Jyotirlinga shrine dedicated to Lord Shiva on the western bank of the sacred Ganga in Varanasi.",
            "extra_meta": {"deity": "Lord Shiva", "jyotirlinga": "1st Moksha Jyotirlinga", "tradition": "Shaivism"},
            "ai_attributes": {"astrological_energy": "Jupiter (Guru) & Ketu Moksha alignment", "planetary_remedy": "Pacifies Saturn (Shani Sade Sati) and Rahu/Ketu doshas."},
        },
        {
            "entity_type": "temple",
            "name": "Sankat Mochan Hanuman Temple",
            "slug": "sankat-mochan-hanuman-temple",
            "place_id": p_map["Varanasi"].id,
            "latitude": 25.2820,
            "longitude": 82.9999,
            "description": "Historic Hanuman shrine founded by saint Goswami Tulsidas in Varanasi.",
            "extra_meta": {"deity": "Lord Hanuman", "founder": "Goswami Tulsidas", "tradition": "Ram Bhakti"},
            "ai_attributes": {"astrological_energy": "Mars (Mangal) & Saturn (Shani)", "planetary_remedy": "Alleviates Manglik Dosha and negative planetary transits."},
        },
        {
            "entity_type": "ghat",
            "name": "Dashashwamedh Ghat",
            "slug": "dashashwamedh-ghat",
            "place_id": p_map["Varanasi"].id,
            "latitude": 25.3069,
            "longitude": 83.0104,
            "description": "Vibrant main ghat of Varanasi famous for Ganga Aarti, where Lord Brahma performed ten horse sacrifices.",
            "extra_meta": {"sacred_water": "Ganges", "created_by": "Lord Brahma"},
            "ai_attributes": {"astrological_energy": "Sun (Surya) & Brahma Tejas"},
        },
        {
            "entity_type": "saint",
            "name": "Goswami Tulsidas",
            "slug": "goswami-tulsidas",
            "place_id": p_map["Varanasi"].id,
            "latitude": 25.2886,
            "longitude": 83.0063,
            "description": "16th-century Vaishnava saint who composed the Ramcharitmanas and Hanuman Chalisa at Tulsi Ghat.",
            "extra_meta": {"period": "1532–1623", "works": ["Ramcharitmanas", "Hanuman Chalisa"]},
            "ai_attributes": {"spiritual_lineage": "Ramanandi Sampradaya"},
        },
        {
            "entity_type": "river",
            "name": "Ganga (Sacred Ganges)",
            "slug": "sacred-river-ganga",
            "place_id": p_map["Varanasi"].id,
            "latitude": 25.3080,
            "longitude": 83.0125,
            "description": "Sacred north-flowing (Uttaravahini) river at Varanasi.",
            "extra_meta": {"deity": "Maa Ganga", "flow_direction": "Uttaravahini"},
            "ai_attributes": {"astrological_energy": "Moon (Chandra) & Jupiter (Guru)", "planetary_remedy": "Purifies Chandra Dosha."},
        },
        {
            "entity_type": "historical_place",
            "name": "Red Fort (Lal Qila)",
            "slug": "red-fort-delhi",
            "place_id": p_map["Delhi"].id,
            "latitude": 28.6562,
            "longitude": 77.2410,
            "description": "UNESCO World Heritage Mughal fortress built by Emperor Shah Jahan in 1638.",
            "extra_meta": {"unesco": True, "construction_year": 1638},
            "ai_attributes": {"astrological_energy": "Mars (Mangal) & Sun (Surya) Sovereignty"},
        },
        {
            "entity_type": "monument",
            "name": "Jama Masjid (Masjid-i-Jahan-Numa)",
            "slug": "jama-masjid-delhi",
            "place_id": p_map["Delhi"].id,
            "latitude": 28.6508,
            "longitude": 77.2334,
            "description": "Historic 17th-century imperial mosque of Old Delhi.",
            "extra_meta": {"builder": "Shah Jahan", "construction_year": 1656},
            "ai_attributes": {"historical_significance": "Architectural focal point of Shahjahanabad."},
        },
        {
            "entity_type": "temple",
            "name": "Kalkaji Temple (Manokamna Siddha Peeth)",
            "slug": "kalkaji-temple-delhi",
            "place_id": p_map["Delhi"].id,
            "latitude": 28.5492,
            "longitude": 77.2589,
            "description": "Ancient Shaktipeeth dedicated to Maa Kali dating back to Mahabharata heritage.",
            "extra_meta": {"deity": "Maa Kalika (Kali)", "tradition": "Shaktism"},
            "ai_attributes": {"astrological_energy": "Rahu & Ketu Dosha Nivarana", "planetary_remedy": "Removes fear and planetary afflictions."},
        },
        {
            "entity_type": "temple",
            "name": "Lotus Temple (Baháʼí House of Worship)",
            "slug": "lotus-temple-delhi",
            "place_id": p_map["Delhi"].id,
            "latitude": 28.5535,
            "longitude": 77.2588,
            "description": "Lotus-shaped meditative House of Worship built with 27 marble petals.",
            "extra_meta": {"petal_count": 27, "tradition": "Universalist / Baháʼí"},
            "ai_attributes": {"astrological_energy": "Venus (Shukra) & Moon (Chandra) Harmony"},
        },
        {
            "entity_type": "temple",
            "name": "Akshardham Temple (Swaminarayan Akshardham)",
            "slug": "akshardham-temple-delhi",
            "place_id": p_map["Delhi"].id,
            "latitude": 28.6127,
            "longitude": 77.2773,
            "description": "Grand Vedic sandstone temple complex along the Yamuna bank.",
            "extra_meta": {"deity": "Bhagwan Swaminarayan", "tradition": "Swaminarayan Sampradaya"},
            "ai_attributes": {"astrological_energy": "Jupiter (Guru) Sattvic Tejas"},
        },
        {
            "entity_type": "observatory",
            "name": "Jantar Mantar Astronomical Observatory",
            "slug": "jantar-mantar-delhi",
            "place_id": p_map["Delhi"].id,
            "latitude": 28.6271,
            "longitude": 77.2166,
            "description": "Monumental equinoctial sundial built in 1724 by Maharaja Jai Singh II for astronomical tables.",
            "extra_meta": {"founder": "Maharaja Jai Singh II", "year": 1724, "instruments": ["Samrat Yantra", "Jayaprakash Yantra"]},
            "ai_attributes": {"astrological_energy": "Solar Meridian & Planetary Transit Alignment"},
        },
        {
            "entity_type": "temple",
            "name": "Augarnath Temple (Kali Paltan Mandir)",
            "slug": "augarnath-temple-meerut",
            "place_id": p_map["Meerut"].id,
            "latitude": 29.0110,
            "longitude": 77.6940,
            "description": "Ancient Shiva temple in Meerut associated with the 1857 Indian independence uprising and Swayambhu Shivalinga.",
            "extra_meta": {"deity": "Lord Shiva", "tradition": "Shaivism"},
            "ai_attributes": {"astrological_energy": "Mars (Mangal) & Shiva Courage Alignment"},
        },
        {
            "entity_type": "temple",
            "name": "Mahakaleshwar Jyotirlinga",
            "slug": "mahakaleshwar-ujjain",
            "place_id": p_map["Ujjain"].id,
            "latitude": 23.1828,
            "longitude": 75.7682,
            "description": "South-facing (Dakshinamukhi) Jyotirlinga located at the historic prime meridian of Vedic astronomy (Ujjayini).",
            "extra_meta": {"deity": "Lord Shiva (Mahakala)", "jyotirlinga": "3rd Jyotirlinga"},
            "ai_attributes": {"astrological_energy": "Mars (Mangal) & Time Lord (Kala) Meridian"},
        },
    ]

    e_map: Dict[str, Entity] = {}
    for ed in entities_data:
        existing_ent = (await db.execute(select(Entity).where(Entity.slug == ed["slug"]))).scalar_one_or_none()
        if existing_ent:
            e_map[ed["slug"]] = existing_ent
            continue
        corpus = entity_to_corpus_text(
            ed["name"],
            ed["entity_type"],
            ed["description"],
            ed["extra_meta"],
            ed["ai_attributes"],
        )
        ent = Entity(**ed, embedding=embed_text(corpus), status="published")
        db.add(ent)
        await db.flush()
        e_map[ed["slug"]] = ent

    # 7. Sample Knowledge Graph Relations
    relations_pairs = [
        ("kashi-vishwanath-temple", "sacred-river-ganga", "located_on_river", 1.0),
        ("dashashwamedh-ghat", "sacred-river-ganga", "lies_along", 1.0),
        ("sankat-mochan-hanuman-temple", "goswami-tulsidas", "founded_by", 1.0),
    ]
    for src_slug, tgt_slug, rel_type, weight in relations_pairs:
        src_id, tgt_id = e_map[src_slug].id, e_map[tgt_slug].id
        rel_exists = (
            await db.execute(
                select(EntityRelation).where(
                    EntityRelation.source_entity_id == src_id,
                    EntityRelation.target_entity_id == tgt_id,
                    EntityRelation.relation_type == rel_type,
                )
            )
        ).scalar_one_or_none()
        if not rel_exists:
            db.add(
                EntityRelation(
                    source_entity_id=src_id,
                    target_entity_id=tgt_id,
                    relation_type=rel_type,
                    weight=weight,
                )
            )

    await db.commit()
    return {
        "countries": len(c_map),
        "states": len(s_map),
        "districts": len(d_map),
        "places": len(p_map),
        "entities": len(e_map),
    }
