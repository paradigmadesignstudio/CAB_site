import { useMemo, useState } from "react";
import { MapPin, Search } from "lucide-react";
import { DirectoryEntityGrid } from "@/pages/components/directory/DirectoryEntityCard";
import { PremiumSectionHeader } from "@/pages/components/premium";
import { useDebouncedValue } from "@/hooks/useDebouncedValue";
import { LaboratoryCardView } from "@/pages/academy/components/LaboratoryCard";
import { LaboratoryMap } from "@/pages/academy/components/LaboratoryMap";
import type { AcademyLaboratoriesSectionContent, LaboratoryCard } from "@/pages/academy/types";

interface AcademyLaboratoriesSectionProps {
  content: AcademyLaboratoriesSectionContent;
  laboratories: LaboratoryCard[];
}

const inputClassName =
  "h-14 w-full rounded-2xl border-2 border-[#003B7A]/15 bg-white/95 pl-12 pr-4 text-sm font-medium shadow-[0_8px_30px_-12px_rgba(0,59,122,0.2)] outline-none backdrop-blur-sm transition-all placeholder:text-[#003B7A]/35 focus:border-[#009739]/50 focus:ring-2 focus:ring-[#009739]/20";

function filterLaboratories(
  laboratories: LaboratoryCard[],
  state: string,
  term: string,
): LaboratoryCard[] {
  const query = term.trim().toLowerCase();

  return laboratories.filter((laboratory) => {
    if (laboratory.name.trim() === "") {
      return false;
    }

    if (state !== "" && laboratory.state !== state) {
      return false;
    }

    if (query === "") {
      return true;
    }

    const haystack = [
      laboratory.name,
      laboratory.city,
      laboratory.state,
      laboratory.country,
      laboratory.summary,
      laboratory.roleLabel,
      ...laboratory.cambios,
    ]
      .join(" ")
      .toLowerCase();

    return haystack.includes(query);
  });
}

export function AcademyLaboratoriesSection({
  content,
  laboratories,
}: AcademyLaboratoriesSectionProps) {
  const [searchTerm, setSearchTerm] = useState("");
  const [selectedState, setSelectedState] = useState("");
  const debouncedSearch = useDebouncedValue(searchTerm, 250);
  const debouncedState = useDebouncedValue(selectedState, 150);

  const states = useMemo(
    () => [...new Set(laboratories.map((laboratory) => laboratory.state).filter(Boolean))].sort(),
    [laboratories],
  );

  const filtered = useMemo(
    () => filterLaboratories(laboratories, debouncedState, debouncedSearch),
    [laboratories, debouncedState, debouncedSearch],
  );

  const isFiltering = searchTerm !== debouncedSearch || selectedState !== debouncedState;
  const resultsLabel = filtered.length === 1 ? "1 laboratório" : `${filtered.length} laboratórios`;

  if (laboratories.length === 0) {
    return null;
  }

  return (
    <section id="laboratorios" aria-labelledby="laboratorios-title" className="mx-auto max-w-6xl px-4 sm:px-6">
      <PremiumSectionHeader
        label={content.label}
        title={<span id="laboratorios-title">{content.title}</span>}
        description={content.description}
        className="text-center [&_h2]:mx-auto [&_p]:mx-auto"
      />

      <div className="mx-auto mb-8 flex max-w-4xl flex-col gap-4 md:flex-row">
        <div className="relative flex-1">
          <Search className="absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-[#003B7A]/40" />
          <input
            type="text"
            placeholder={content.searchPlaceholder}
            value={searchTerm}
            onChange={(event) => setSearchTerm(event.target.value)}
            className={inputClassName}
            aria-label="Pesquisar laboratórios"
          />
        </div>

        <div className="relative md:w-56">
          <MapPin className="absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-[#003B7A]/40" />
          <select
            value={selectedState}
            onChange={(event) => setSelectedState(event.target.value)}
            className={`${inputClassName} cursor-pointer appearance-none pr-10`}
            aria-label="Filtrar por estado"
          >
            <option value="">Todos os estados</option>
            {states.map((state) => (
              <option key={state} value={state}>
                {state}
              </option>
            ))}
          </select>
          <div className="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2">
            <svg className="h-4 w-4 text-[#003B7A]/40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 9l-7 7-7-7" />
            </svg>
          </div>
        </div>
      </div>

      <LaboratoryMap laboratories={filtered} />

      <div className="mt-10">
        <p className="mb-4 text-center font-mono text-[10px] font-bold uppercase tracking-[0.22em] text-[#003B7A]/45">
          {resultsLabel}
        </p>

        {isFiltering && filtered.length > 0 && (
          <p className="mb-4 text-center text-xs text-[#003B7A]/45" aria-live="polite">
            Atualizando resultados…
          </p>
        )}

        {filtered.length > 0 ? (
          <DirectoryEntityGrid
            items={filtered}
            renderCard={(laboratory, index) => (
              <LaboratoryCardView key={laboratory.slug} laboratory={laboratory} index={index} />
            )}
          />
        ) : (
          <p className="py-12 text-center text-sm text-[#003B7A]/55">{content.emptyMessage}</p>
        )}
      </div>
    </section>
  );
}
