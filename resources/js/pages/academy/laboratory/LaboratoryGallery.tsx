import { useCallback, useEffect, useRef, useState } from "react";
import { createPortal } from "react-dom";
import { ChevronLeft, ChevronRight, X } from "lucide-react";
import { useLightMotion } from "@/hooks/useLightMotion";
import type { Foto } from "@/pages/academy/types";

const VISIBLE = 3;
const HOLD_MS = 7000;
const BLINK_MS = 160;

function present(value: string | null | undefined): value is string {
  return typeof value === "string" && value.trim() !== "";
}

function indexLabel(index: number): string {
  return String(index + 1).padStart(2, "0");
}

function caption(foto: Foto, index: number): string {
  const figure = `FIG. ${indexLabel(index)}`;

  return present(foto.legenda) ? `${figure} — ${foto.legenda}` : figure;
}

function windowAt(fotos: Foto[], cursor: number): Array<{ foto: Foto; index: number }> {
  const count = Math.min(VISIBLE, fotos.length);

  return Array.from({ length: count }, (_, slot) => {
    const index = (cursor + slot) % fotos.length;

    return { foto: fotos[index], index };
  });
}

export function LaboratoryGallery({ fotos }: { fotos: Foto[] }) {
  const light = useLightMotion();
  const [cursor, setCursor] = useState(0);
  const [lit, setLit] = useState(true);
  const [active, setActive] = useState<number | null>(null);
  const close = useCallback(() => setActive(null), []);
  const rotates = !light && fotos.length > VISIBLE;
  const visible = windowAt(fotos, rotates ? cursor : 0);
  const timer = useRef(0);
  const generation = useRef(0);

  useEffect(() => {
    window.clearTimeout(timer.current);
    const generationId = generation.current + 1;
    generation.current = generationId;

    if (!rotates || active !== null) {
      return;
    }

    const arm = (delay: number, action: () => void) => {
      timer.current = window.setTimeout(() => {
        if (generation.current !== generationId) {
          return;
        }

        action();
      }, delay);
    };

    const cycle = () => {
      arm(HOLD_MS, () => {
        setLit(false);
        arm(BLINK_MS, () => {
          setCursor((current) => (current + 1) % fotos.length);
          setLit(true);
          cycle();
        });
      });
    };

    cycle();

    return () => {
      generation.current += 1;
      window.clearTimeout(timer.current);
    };
  }, [active, fotos.length, rotates]);

  useEffect(() => {
    if (!rotates) {
      return;
    }

    const next = (cursor + 1) % fotos.length;

    for (let slot = 0; slot < VISIBLE; slot += 1) {
      const image = new Image();
      image.src = fotos[(next + slot) % fotos.length].url;
    }
  }, [cursor, fotos, rotates]);

  return (
    <>
      <ul className="grid gap-6 sm:grid-cols-2">
        {visible.map(({ foto, index }, slot) => (
          <li key={`${foto.id || foto.url}-${index}`} className={slot === 0 ? "sm:col-span-2" : ""}>
            <button
              type="button"
              onClick={() => setActive(index)}
              className={`group block w-full text-left ${rotates ? "transition-opacity duration-150 ease-linear" : ""} ${lit ? "opacity-100" : "pointer-events-none opacity-0"}`}
            >
              <figure className="border border-slate-200 bg-white p-2 shadow-xs">
                <div className="relative overflow-hidden">
                  <img
                    src={foto.url}
                    alt={foto.legenda ?? ""}
                    loading="lazy"
                    decoding="async"
                    className={`w-full object-cover motion-reduce:transition-none md:transition-transform md:duration-500 md:group-hover:scale-[1.03] ${slot === 0 ? "aspect-[21/9]" : "aspect-[16/10]"}`}
                  />
                  <span aria-hidden className="pointer-events-none absolute top-3 right-3 bg-[#001836]/85 px-2.5 py-1 font-mono text-[10px] tracking-wider text-white uppercase opacity-0 transition-opacity md:group-hover:opacity-100">
                    Ampliar
                  </span>
                </div>
                <figcaption className="mt-2 bg-slate-50 px-3 py-2 font-mono text-xs tracking-wider text-slate-500 uppercase">
                  {caption(foto, index)}
                </figcaption>
              </figure>
            </button>
          </li>
        ))}
      </ul>

      {active !== null && (
        <LaboratoryLightbox
          fotos={fotos}
          index={active}
          onIndexChange={setActive}
          onClose={close}
        />
      )}
    </>
  );
}

function LaboratoryLightbox({
  fotos,
  index,
  onIndexChange,
  onClose,
}: {
  fotos: Foto[];
  index: number;
  onIndexChange: (index: number) => void;
  onClose: () => void;
}) {
  const foto = fotos[index];
  const several = fotos.length > 1;

  useEffect(() => {
    const previous = document.body.style.overflow;
    document.body.style.overflow = "hidden";

    return () => {
      document.body.style.overflow = previous;
    };
  }, []);

  useEffect(() => {
    const onKey = (event: KeyboardEvent) => {
      if (event.key === "Escape") {
        onClose();
      }

      if (!several) {
        return;
      }

      if (event.key === "ArrowRight") {
        onIndexChange((index + 1) % fotos.length);
      }

      if (event.key === "ArrowLeft") {
        onIndexChange((index - 1 + fotos.length) % fotos.length);
      }
    };

    window.addEventListener("keydown", onKey);

    return () => window.removeEventListener("keydown", onKey);
  }, [fotos.length, index, onClose, onIndexChange, several]);

  if (!foto || typeof document === "undefined") {
    return null;
  }

  return createPortal(
    <div
      className="fixed inset-0 z-[80] bg-[#00142C]"
      role="dialog"
      aria-modal="true"
      aria-label="Registro visual"
      onClick={onClose}
    >
      <button
        type="button"
        onClick={onClose}
        className="absolute top-5 right-5 z-10 flex size-11 items-center justify-center border border-white/20 text-white"
        aria-label="Fechar galeria"
      >
        <X className="size-5" />
      </button>

      {several && (
        <button
          type="button"
          onClick={(event) => {
            event.stopPropagation();
            onIndexChange((index - 1 + fotos.length) % fotos.length);
          }}
          className="absolute top-1/2 left-4 z-10 flex size-12 -translate-y-1/2 items-center justify-center border border-white/20 text-white sm:left-8"
          aria-label="Foto anterior"
        >
          <ChevronLeft className="size-6" />
        </button>
      )}

      <figure
        className="flex h-full flex-col items-center justify-center px-20 py-16"
        onClick={(event) => event.stopPropagation()}
      >
        <img
          src={foto.url}
          alt={foto.legenda ?? ""}
          className="max-h-[calc(100vh-12rem)] w-auto max-w-[calc(100vw-11rem)] object-contain"
        />
        <figcaption className="mt-4 text-center font-mono text-xs tracking-wider text-slate-300 uppercase">
          {caption(foto, index)}
          <span className="mt-2 block text-slate-500">{index + 1} / {fotos.length}</span>
        </figcaption>
      </figure>

      {several && (
        <button
          type="button"
          onClick={(event) => {
            event.stopPropagation();
            onIndexChange((index + 1) % fotos.length);
          }}
          className="absolute top-1/2 right-4 z-10 flex size-12 -translate-y-1/2 items-center justify-center border border-white/20 text-white sm:right-8"
          aria-label="Próxima foto"
        >
          <ChevronRight className="size-6" />
        </button>
      )}
    </div>,
    document.body,
  );
}
