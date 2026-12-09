import { lazy, Suspense, useMemo, useState } from "react";
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from "@/pages/ui/collapsible";
import { ChevronDown, ChevronUp, Map as MapIcon } from "lucide-react";
import type { LaboratoryCard } from "@/pages/academy/types";

const LaboratoryMapCanvas = lazy(() => import("./LaboratoryMapCanvas"));

interface LaboratoryMapProps {
  laboratories: LaboratoryCard[];
}

function locatedCount(laboratories: LaboratoryCard[]): number {
  return laboratories.filter((laboratory) => {
    const lat = laboratory.coordinates?.lat ?? 0;
    const lng = laboratory.coordinates?.lng ?? 0;

    return lat !== 0 && lng !== 0;
  }).length;
}

export function LaboratoryMap({ laboratories }: LaboratoryMapProps) {
  const [isOpen, setIsOpen] = useState(false);
  const count = useMemo(() => locatedCount(laboratories), [laboratories]);

  return (
    <Collapsible
      open={isOpen}
      onOpenChange={setIsOpen}
      className="w-full overflow-hidden rounded-[1.35rem] border-2 border-[#003B7A]/12 bg-white shadow-[0_12px_40px_-16px_rgba(0,59,122,0.2)]"
    >
      <div className="flex flex-col gap-3 bg-[#003B7A] p-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
        <div className="flex items-center gap-2">
          <MapIcon className="h-5 w-5 text-white" />
          <span className="font-bold text-white">Mapa dos laboratórios</span>
          <span className="font-mono text-[10px] font-bold uppercase tracking-[0.14em] text-white/55">
            ({count} localizados)
          </span>
        </div>
        <CollapsibleTrigger asChild>
          <button
            type="button"
            className="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl bg-[#009739] px-4 text-sm font-bold text-white shadow-[0_8px_20px_-10px_rgba(0,151,57,0.7)] transition-colors hover:bg-[#00b344]"
          >
            {isOpen ? (
              <>
                <ChevronUp className="h-4 w-4" />
                Recolher
              </>
            ) : (
              <>
                <ChevronDown className="h-4 w-4" />
                Expandir mapa
              </>
            )}
          </button>
        </CollapsibleTrigger>
      </div>

      <CollapsibleContent>
        {isOpen ? (
          <div className="h-[450px] w-full">
            <Suspense
              fallback={
                <div className="flex h-full items-center justify-center bg-[#FAFBFC]">
                  <p className="text-sm text-[#003B7A]/50">Carregando mapa...</p>
                </div>
              }
            >
              <LaboratoryMapCanvas laboratories={laboratories} />
            </Suspense>
          </div>
        ) : null}
      </CollapsibleContent>
    </Collapsible>
  );
}
