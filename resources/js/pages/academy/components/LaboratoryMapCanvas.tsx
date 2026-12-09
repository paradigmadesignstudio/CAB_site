import { useEffect, useMemo } from "react";
import { Link } from "@inertiajs/react";
import { Map, MapControls, MapMarker, MarkerContent, MarkerLabel, MarkerPopup, MarkerTooltip, useMap } from "@/pages/ui/map";
import { cabMapProps } from "@/lib/cab-map";
import { MapPin, Microscope } from "lucide-react";
import type { LaboratoryCard } from "@/pages/academy/types";

const DEFAULT_CENTER: [number, number] = [-51.9253, -14.235];
const DEFAULT_ZOOM = 4;

type LocatedLaboratory = LaboratoryCard & {
  coordinates: NonNullable<LaboratoryCard["coordinates"]>;
};

function hasCoordinates(laboratory: LaboratoryCard): laboratory is LocatedLaboratory {
  const lat = laboratory.coordinates?.lat ?? 0;
  const lng = laboratory.coordinates?.lng ?? 0;

  return lat !== 0 && lng !== 0;
}

function focusMap(map: maplibregl.Map, laboratories: LocatedLaboratory[]) {
  if (laboratories.length === 1) {
    map.easeTo({
      center: [laboratories[0].coordinates.lng, laboratories[0].coordinates.lat],
      zoom: 12,
      duration: 600,
    });
    return;
  }

  const lngs = laboratories.map((laboratory) => laboratory.coordinates.lng);
  const lats = laboratories.map((laboratory) => laboratory.coordinates.lat);

  map.fitBounds(
    [
      [Math.min(...lngs), Math.min(...lats)],
      [Math.max(...lngs), Math.max(...lats)],
    ],
    { padding: { top: 56, bottom: 56, left: 56, right: 56 }, duration: 600, maxZoom: 12 },
  );
}

function LaboratoryMapViewport({ laboratories }: { laboratories: LocatedLaboratory[] }) {
  const { map, isLoaded } = useMap();
  const focusKey = laboratories.map((laboratory) => laboratory.id).join(",");

  useEffect(() => {
    if (!map || !isLoaded || laboratories.length === 0) {
      return;
    }

    focusMap(map, laboratories);
  }, [map, isLoaded, focusKey, laboratories]);

  return null;
}

export default function LaboratoryMapCanvas({ laboratories }: { laboratories: LaboratoryCard[] }) {
  const located = useMemo(() => laboratories.filter(hasCoordinates), [laboratories]);

  if (located.length === 0) {
    return (
      <div className="flex h-full items-center justify-center bg-[#FAFBFC] px-6 text-center">
        <p className="text-sm text-[#003B7A]/55">Nenhum laboratório com localização para este filtro.</p>
      </div>
    );
  }

  return (
    <Map {...cabMapProps} center={DEFAULT_CENTER} zoom={DEFAULT_ZOOM} className="h-full w-full">
      <LaboratoryMapViewport laboratories={located} />
      <MapControls position="bottom-right" showZoom showCompass />
      {located.map((laboratory) => (
        <MapMarker
          key={laboratory.id}
          longitude={laboratory.coordinates.lng}
          latitude={laboratory.coordinates.lat}
        >
          <MarkerContent>
            <div className="size-5 cursor-pointer rounded-full border-2 border-white bg-[#009739] shadow-lg" />
            <MarkerLabel position="bottom" className="rounded-full bg-background/90 px-2 py-0.5 shadow-sm">
              {laboratory.city}
            </MarkerLabel>
          </MarkerContent>
          <MarkerTooltip>{laboratory.name}</MarkerTooltip>
          <MarkerPopup className="w-72 overflow-hidden rounded-xl border-border p-0 shadow-xl">
            <div className="flex items-center gap-3 bg-[#003B7A] px-4 py-3 text-white">
              <Microscope className="size-5 shrink-0 text-[#7DFFB2]" />
              <div>
                <p className="text-sm font-bold leading-snug">{laboratory.name}</p>
                <p className="mt-0.5 flex items-center gap-1 text-xs text-white/70">
                  <MapPin className="size-3" />
                  {laboratory.city}, {laboratory.state}
                </p>
              </div>
            </div>
            {laboratory.summary.trim() !== "" && (
              <p className="px-4 pt-3 text-sm leading-relaxed text-[#003B7A]/75">{laboratory.summary}</p>
            )}
            <div className="px-4 py-3">
              <Link
                href={`/academia-cab/laboratorios/${encodeURIComponent(laboratory.slug)}`}
                className="text-sm font-bold text-[#009739] hover:text-[#00b344]"
              >
                Conhecer o laboratório
              </Link>
            </div>
          </MarkerPopup>
        </MapMarker>
      ))}
    </Map>
  );
}
