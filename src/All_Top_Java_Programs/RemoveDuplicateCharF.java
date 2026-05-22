package All_Top_Java_Programs;

import java.util.HashSet;
import java.util.Map;
import java.util.Set;

public class RemoveDuplicateCharF {

	public static void main(String[] args) {

		String str="gprogramming";
		
		char found='\0';
		Set<Character>set=new HashSet<>();
		for(Character ch:str.toCharArray())
		{
			if(set.contains(ch)) {
				
				found=ch;
				break;
				
			}else {
				set.add(ch);
			}
		}
		if(found!='\0')
		{
			System.out.println("found :- "+found);
		}else {
			System.out.println("not found");
		}
		
		
	
	}
}
