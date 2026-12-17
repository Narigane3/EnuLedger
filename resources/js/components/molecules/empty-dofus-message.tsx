import { useState } from 'react';

/** Original ASCII duo: a squat dome-headed bot and a tall humanoid bot. */
const DROIDS = String.raw`
     ___            _______
   .'   '.         /  o o  \
  | (o)   |        |  ___  |
  |_______|        \_/___\_/
  |  [=]  |         __|_|__
  |_______|        / |   | \
   || ||          (_ |___| _)
  _||_||_            |   |
                    _|   |_
`;

export default function EmptyDofusMessage({ message }: { message: string }) {
    const [open, setOpen] = useState(false);

    return (
        <div className="flex flex-col items-center gap-2">
            <button
                type="button"
                className="cursor-pointer underline-offset-4 hover:underline"
                aria-expanded={open}
                data-test="empty-dofus-message"
                onClick={() => setOpen((value) => !value)}
            >
                {message}
            </button>
            {open && (
                <pre
                    className="font-mono text-xs leading-tight text-foreground"
                    aria-hidden="true"
                    data-test="droid-duo"
                >
                    {DROIDS}
                </pre>
            )}
        </div>
    );
}
