import { createContext, useContext, type ComponentProps } from 'react';
import { Link } from 'react-router';

export const WorkspacePaths = createContext<(url: string) => boolean>(() => false);

export function WorkspaceLink({ href, ...props }: ComponentProps<'a'>) {
    const isWorkspacePath = useContext(WorkspacePaths);
    return href && isWorkspacePath(href) ? <Link to={href} {...props} /> : <a href={href} {...props} />;
}
